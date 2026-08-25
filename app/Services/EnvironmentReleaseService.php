<?php

namespace App\Services;

use App\Models\Environment;
use App\Models\EnvironmentPolicy;
use App\Models\EnvironmentPublishRequest;
use App\Models\EnvironmentPublishRequestApproval;
use App\Models\EnvironmentRelease;
use App\Models\EnvironmentReleaseSnapshot;
use App\Models\FlagRule;
use App\Models\FlagSegmentRule;
use App\Models\FlagTarget;
use App\Models\FlagVariant;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class EnvironmentReleaseService
{
    public function requiredApprovalsFor(Environment $environment): int
    {
        $policy = $this->policyFor($environment);
        if ($policy) {
            return max(1, (int) $policy->required_approvals);
        }

        return $environment->key === 'prod'
            ? max(2, (int) config('flagforge.approval.prod_required_approvals', 2))
            : 1;
    }

    public function ensureDraftExists(Environment $environment): void
    {
        $release = EnvironmentRelease::query()->firstOrCreate(
            ['environment_id' => $environment->id],
            ['draft_version' => 1, 'published_version' => 1]
        );

        if ($release->draft_version !== $release->published_version) {
            return;
        }

        DB::transaction(function () use ($environment, $release): void {
            FlagRule::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', true)
                ->each(function (FlagRule $published): void {
                    FlagRule::query()->updateOrCreate(
                        ['flag_id' => $published->flag_id, 'environment_id' => $published->environment_id, 'is_published' => false],
                        [
                            'enabled' => $published->enabled,
                            'rollout_percentage' => $published->rollout_percentage,
                            'salt' => $published->salt,
                            'default_value' => $published->default_value,
                            'conditions' => $published->conditions,
                            'updated_by_user_id' => $published->updated_by_user_id,
                        ]
                    );
                });

            FlagTarget::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', true)
                ->each(function (FlagTarget $published): void {
                    FlagTarget::query()->updateOrCreate(
                        [
                            'flag_id' => $published->flag_id,
                            'environment_id' => $published->environment_id,
                            'user_key' => $published->user_key,
                            'is_published' => false,
                        ],
                        ['value' => $published->value, 'string_value' => $published->string_value]
                    );
                });

            FlagSegmentRule::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', true)
                ->each(function (FlagSegmentRule $published): void {
                    FlagSegmentRule::query()->updateOrCreate(
                        [
                            'flag_id' => $published->flag_id,
                            'environment_id' => $published->environment_id,
                            'segment_id' => $published->segment_id,
                            'is_published' => false,
                        ],
                        ['value' => $published->value, 'string_value' => $published->string_value, 'priority' => $published->priority]
                    );
                });

            FlagVariant::query()->where('environment_id', $environment->id)->where('is_published', false)->delete();
            FlagVariant::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', true)
                ->each(function (FlagVariant $published): void {
                    FlagVariant::query()->create([
                        'flag_id' => $published->flag_id,
                        'environment_id' => $published->environment_id,
                        'is_published' => false,
                        'value' => $published->value,
                        'weight' => $published->weight,
                        'sort_order' => $published->sort_order,
                    ]);
                });

            $release->update(['draft_version' => $release->draft_version + 1]);
        });
    }

    public function createPublishRequest(
        Project $project,
        Environment $environment,
        User $requester,
        ?string $note = null,
        ?CarbonInterface $scheduledFor = null
    ): EnvironmentPublishRequest {
        $existing = EnvironmentPublishRequest::query()
            ->where('project_id', $project->id)
            ->where('environment_id', $environment->id)
            ->where('status', 'PENDING')
            ->latest('id')
            ->first();

        if ($existing) {
            if ($scheduledFor && ! $existing->scheduled_for) {
                $existing->update(['scheduled_for' => $scheduledFor]);
            }

            return $existing;
        }

        $includesCriticalChanges = $this->containsCriticalChanges($environment);
        $requiredApprovals = $this->requiredApprovalsFor($environment);
        $policy = $this->policyFor($environment);
        if ($includesCriticalChanges && ($policy?->require_two_person_for_critical ?? true)) {
            $requiredApprovals = max($requiredApprovals, 2);
        }

        return EnvironmentPublishRequest::query()->create([
            'project_id' => $project->id,
            'environment_id' => $environment->id,
            'requested_by_user_id' => $requester->id,
            'status' => 'PENDING',
            'required_approvals' => $requiredApprovals,
            'includes_critical_changes' => $includesCriticalChanges,
            'scheduled_for' => $scheduledFor,
            'note' => $note,
        ]);
    }

    public function latestPendingRequest(Environment $environment): ?EnvironmentPublishRequest
    {
        return EnvironmentPublishRequest::query()
            ->where('environment_id', $environment->id)
            ->where('status', 'PENDING')
            ->latest('id')
            ->first();
    }

    public function approveRequest(EnvironmentPublishRequest $request, User $reviewer): array
    {
        if ($request->status !== 'PENDING') {
            return ['request' => $request->fresh(), 'is_final' => false, 'approval_count' => $request->approvals()->count()];
        }

        if ($request->requested_by_user_id === $reviewer->id) {
            abort(422, 'Requester cannot self-approve.');
        }

        EnvironmentPublishRequestApproval::query()->firstOrCreate([
            'publish_request_id' => $request->id,
            'approved_by_user_id' => $reviewer->id,
        ]);

        $approvalCount = $request->approvals()->count();
        $required = max(1, (int) $request->required_approvals);
        $isFinal = $approvalCount >= $required;

        if ($isFinal) {
            $request->update([
                'status' => 'APPROVED',
                'reviewed_by_user_id' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
        }

        return [
            'request' => $request->fresh(),
            'is_final' => $isFinal,
            'approval_count' => $approvalCount,
            'required_approvals' => $required,
        ];
    }

    public function rejectRequest(EnvironmentPublishRequest $request, User $reviewer, ?string $note = null): EnvironmentPublishRequest
    {
        $request->update([
            'status' => 'REJECTED',
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
            'note' => $note ?: $request->note,
        ]);

        return $request->fresh();
    }

    public function markScheduled(EnvironmentPublishRequest $request, User $reviewer): EnvironmentPublishRequest
    {
        $request->update([
            'status' => 'SCHEDULED',
            'reviewed_by_user_id' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        return $request->fresh();
    }

    public function markPublishedRequest(EnvironmentPublishRequest $request, User $publisher): EnvironmentPublishRequest
    {
        $request->update([
            'status' => 'PUBLISHED',
            'published_at' => now(),
            'published_by_user_id' => $publisher->id,
        ]);

        return $request->fresh();
    }

    public function publish(Environment $environment, ?User $actor = null): EnvironmentRelease
    {
        return DB::transaction(function () use ($environment, $actor) {
            $release = EnvironmentRelease::query()->firstOrCreate(
                ['environment_id' => $environment->id],
                ['draft_version' => 1, 'published_version' => 1]
            );

            $draft = $this->captureState($environment, false);
            $this->applyState($environment, true, $draft);

            $release->update(['published_version' => $release->draft_version]);
            $snapshotPayload = $this->captureState($environment, true);
            $this->saveSnapshot($environment, $environment->project_id, $release->published_version, $snapshotPayload, $actor?->id);

            return $release->fresh();
        });
    }

    public function rollback(Environment $environment, EnvironmentReleaseSnapshot $snapshot, ?User $actor = null): EnvironmentRelease
    {
        return DB::transaction(function () use ($environment, $snapshot, $actor) {
            $release = EnvironmentRelease::query()->firstOrCreate(
                ['environment_id' => $environment->id],
                ['draft_version' => 1, 'published_version' => 1]
            );

            $this->applyState($environment, true, $snapshot->payload);
            $this->applyState($environment, false, $snapshot->payload);

            $newVersion = max($release->draft_version, $release->published_version) + 1;
            $release->update(['published_version' => $newVersion, 'draft_version' => $newVersion]);
            $this->saveSnapshot($environment, $environment->project_id, $newVersion, $snapshot->payload, $actor?->id);

            return $release->fresh();
        });
    }

    public function snapshots(Environment $environment)
    {
        return EnvironmentReleaseSnapshot::query()
            ->where('environment_id', $environment->id)
            ->latest('version');
    }

    public function dueScheduledRequestsQuery()
    {
        return EnvironmentPublishRequest::query()
            ->where('status', 'SCHEDULED')
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', now())
            ->orderBy('scheduled_for');
    }

    private function captureState(Environment $environment, bool $published): array
    {
        return [
            'rules' => FlagRule::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', $published)
                ->get(['flag_id', 'enabled', 'rollout_percentage', 'salt', 'default_value', 'conditions', 'updated_by_user_id'])
                ->toArray(),
            'targets' => FlagTarget::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', $published)
                ->get(['flag_id', 'user_key', 'value', 'string_value'])
                ->toArray(),
            'segment_rules' => FlagSegmentRule::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', $published)
                ->get(['flag_id', 'segment_id', 'value', 'string_value', 'priority'])
                ->toArray(),
            'variants' => FlagVariant::query()
                ->where('environment_id', $environment->id)
                ->where('is_published', $published)
                ->get(['flag_id', 'value', 'weight', 'sort_order'])
                ->toArray(),
        ];
    }

    private function applyState(Environment $environment, bool $published, array $payload): void
    {
        FlagRule::query()->where('environment_id', $environment->id)->where('is_published', $published)->delete();
        FlagTarget::query()->where('environment_id', $environment->id)->where('is_published', $published)->delete();
        FlagSegmentRule::query()->where('environment_id', $environment->id)->where('is_published', $published)->delete();
        FlagVariant::query()->where('environment_id', $environment->id)->where('is_published', $published)->delete();

        foreach (($payload['rules'] ?? []) as $rule) {
            FlagRule::query()->create([
                'flag_id' => $rule['flag_id'],
                'environment_id' => $environment->id,
                'is_published' => $published,
                'enabled' => $rule['enabled'],
                'rollout_percentage' => $rule['rollout_percentage'],
                'salt' => $rule['salt'],
                'default_value' => $rule['default_value'] ?? null,
                'conditions' => $rule['conditions'] ?? null,
                'updated_by_user_id' => $rule['updated_by_user_id'] ?? null,
            ]);
        }

        foreach (($payload['targets'] ?? []) as $target) {
            FlagTarget::query()->create([
                'flag_id' => $target['flag_id'],
                'environment_id' => $environment->id,
                'is_published' => $published,
                'user_key' => $target['user_key'],
                'value' => $target['value'],
                'string_value' => $target['string_value'] ?? null,
            ]);
        }

        foreach (($payload['segment_rules'] ?? []) as $segmentRule) {
            FlagSegmentRule::query()->create([
                'flag_id' => $segmentRule['flag_id'],
                'environment_id' => $environment->id,
                'is_published' => $published,
                'segment_id' => $segmentRule['segment_id'],
                'value' => $segmentRule['value'],
                'string_value' => $segmentRule['string_value'] ?? null,
                'priority' => $segmentRule['priority'] ?? 100,
            ]);
        }

        foreach (($payload['variants'] ?? []) as $variant) {
            FlagVariant::query()->create([
                'flag_id' => $variant['flag_id'],
                'environment_id' => $environment->id,
                'is_published' => $published,
                'value' => $variant['value'],
                'weight' => $variant['weight'] ?? 0,
                'sort_order' => $variant['sort_order'] ?? 0,
            ]);
        }
    }

    private function saveSnapshot(Environment $environment, int $projectId, int $version, array $payload, ?int $actorUserId): void
    {
        EnvironmentReleaseSnapshot::query()->updateOrCreate(
            ['environment_id' => $environment->id, 'version' => $version],
            [
                'project_id' => $projectId,
                'payload' => $payload,
                'created_by_user_id' => $actorUserId,
            ]
        );
    }

    private function policyFor(Environment $environment): ?EnvironmentPolicy
    {
        return EnvironmentPolicy::query()
            ->where('project_id', $environment->project_id)
            ->where('environment_id', $environment->id)
            ->first();
    }

    private function containsCriticalChanges(Environment $environment): bool
    {
        $criticalFlagIds = \App\Models\FeatureFlag::query()
            ->where('project_id', $environment->project_id)
            ->where('is_critical', true)
            ->pluck('id')
            ->all();
        if ($criticalFlagIds === []) {
            return false;
        }

        $publishedRules = FlagRule::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', true)
            ->whereIn('flag_id', $criticalFlagIds)
            ->get()
            ->keyBy('flag_id');
        $draftRules = FlagRule::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', false)
            ->whereIn('flag_id', $criticalFlagIds)
            ->get()
            ->keyBy('flag_id');

        foreach ($draftRules as $flagId => $rule) {
            $pub = $publishedRules->get($flagId);
            if (! $pub) {
                return true;
            }
            if (
                $pub->enabled !== $rule->enabled ||
                $pub->rollout_percentage !== $rule->rollout_percentage ||
                $pub->salt !== $rule->salt ||
                $pub->default_value !== $rule->default_value ||
                json_encode($pub->conditions) !== json_encode($rule->conditions)
            ) {
                return true;
            }
        }

        foreach ($publishedRules as $flagId => $rule) {
            if (! $draftRules->has($flagId)) {
                return true;
            }
        }

        $publishedTargets = FlagTarget::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', true)
            ->whereIn('flag_id', $criticalFlagIds)
            ->get()
            ->keyBy(fn (FlagTarget $t) => "{$t->flag_id}:{$t->user_key}");
        $draftTargets = FlagTarget::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', false)
            ->whereIn('flag_id', $criticalFlagIds)
            ->get()
            ->keyBy(fn (FlagTarget $t) => "{$t->flag_id}:{$t->user_key}");
        if ($publishedTargets->count() !== $draftTargets->count()) {
            return true;
        }
        foreach ($draftTargets as $key => $target) {
            $pub = $publishedTargets->get($key);
            if (! $pub || $pub->value !== $target->value || $pub->string_value !== $target->string_value) {
                return true;
            }
        }

        $publishedSegmentRules = FlagSegmentRule::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', true)
            ->whereIn('flag_id', $criticalFlagIds)
            ->get()
            ->keyBy(fn (FlagSegmentRule $r) => "{$r->flag_id}:{$r->segment_id}");
        $draftSegmentRules = FlagSegmentRule::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', false)
            ->whereIn('flag_id', $criticalFlagIds)
            ->get()
            ->keyBy(fn (FlagSegmentRule $r) => "{$r->flag_id}:{$r->segment_id}");
        if ($publishedSegmentRules->count() !== $draftSegmentRules->count()) {
            return true;
        }
        foreach ($draftSegmentRules as $key => $rule) {
            $pub = $publishedSegmentRules->get($key);
            if (! $pub || $pub->value !== $rule->value || $pub->string_value !== $rule->string_value || $pub->priority !== $rule->priority) {
                return true;
            }
        }

        return false;
    }
}
