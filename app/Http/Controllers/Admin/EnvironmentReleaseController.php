<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Environment;
use App\Models\EnvironmentPolicy;
use App\Models\EnvironmentPublishRequest;
use App\Models\EnvironmentReleaseSnapshot;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;
use App\Services\EnvironmentReleaseEventLogger;
use App\Services\EnvironmentReleaseService;
use App\Services\PublishRequestNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class EnvironmentReleaseController extends Controller
{
    public function requestPublish(
        Project $project,
        Environment $environment,
        EnvironmentReleaseService $releaseService,
        PublishRequestNotificationService $notificationService,
        AuditLogger $auditLogger,
        EnvironmentReleaseEventLogger $eventLogger,
        Request $request
    ) {
        $this->authorize('edit-project', $project);
        abort_unless($environment->project_id === $project->id, 404);
        abort_unless($environment->key === 'prod', 422, 'Publish request flow is required only for production.');

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
            'scheduled_for' => ['nullable', 'date', 'after:now'],
        ]);

        $publishRequest = $releaseService->createPublishRequest(
            $project,
            $environment,
            $request->user(),
            $data['note'] ?? null,
            isset($data['scheduled_for']) ? Carbon::parse($data['scheduled_for']) : null
        );
        $notificationService->notifyRequested($publishRequest->load(['project', 'environment', 'requestedBy']));

        $auditLogger->log(
            'PUBLISH_REQUESTED',
            'EnvironmentPublishRequest',
            (string) $publishRequest->id,
            null,
            $publishRequest->toArray(),
            $request->user()
        );
        $eventLogger->log(
            $environment,
            'PUBLISH_REQUESTED',
            $request->user(),
            $publishRequest,
            null,
            [
                'scheduled_for' => $publishRequest->scheduled_for?->toIso8601String(),
                'required_approvals' => $publishRequest->required_approvals,
                'includes_critical_changes' => $publishRequest->includes_critical_changes,
            ]
        );

        return back()->with('status', 'Publish request created.');
    }

    public function approve(
        Project $project,
        Environment $environment,
        EnvironmentPublishRequest $publishRequest,
        EnvironmentReleaseService $releaseService,
        PublishRequestNotificationService $notificationService,
        ConfigCacheVersionService $cacheVersionService,
        AuditLogger $auditLogger,
        EnvironmentReleaseEventLogger $eventLogger,
        Request $request
    ) {
        $this->authorize('manage-project', $project);
        abort_unless(
            $environment->project_id === $project->id &&
            $publishRequest->project_id === $project->id &&
            $publishRequest->environment_id === $environment->id &&
            $publishRequest->status === 'PENDING',
            404
        );

        $alreadyApprovedByUser = $publishRequest->approvals()
            ->where('approved_by_user_id', $request->user()->id)
            ->exists();
        $approvalCountAfterThisAction = $publishRequest->approvals()->count() + ($alreadyApprovedByUser ? 0 : 1);
        $requiredApprovals = max(1, (int) $publishRequest->required_approvals);
        if ($environment->key === 'prod' && $approvalCountAfterThisAction >= $requiredApprovals) {
            $this->requireBreakGlass($request, 'prod approval');
        }

        $result = $releaseService->approveRequest($publishRequest, $request->user());
        /** @var EnvironmentPublishRequest $updatedRequest */
        $updatedRequest = $result['request']->load(['project', 'environment', 'requestedBy', 'approvals']);
        $notificationService->notifyApproved($updatedRequest, $request->user(), (bool) $result['is_final']);

        if ($result['is_final']) {
            if ($updatedRequest->scheduled_for && $updatedRequest->scheduled_for->isFuture()) {
                $releaseService->markScheduled($updatedRequest, $request->user());
                $auditLogger->log(
                    'PUBLISH_SCHEDULED',
                    'EnvironmentPublishRequest',
                    (string) $publishRequest->id,
                    null,
                    ['scheduled_for' => $updatedRequest->scheduled_for?->toIso8601String(), 'approval_count' => $result['approval_count']],
                    $request->user()
                );
                $eventLogger->log(
                    $environment,
                    'PUBLISH_SCHEDULED',
                    $request->user(),
                    $updatedRequest,
                    null,
                    ['scheduled_for' => $updatedRequest->scheduled_for?->toIso8601String()]
                );

                return back()->with('status', 'Final approval received. Publish scheduled for '.$updatedRequest->scheduled_for?->toDateTimeString().'.');
            }

            $release = $releaseService->publish($environment, $request->user());
            $releaseService->markPublishedRequest($updatedRequest, $request->user());
            $cacheVersionService->bump($project->id, $environment->id);

            $auditLogger->log(
                'PUBLISH_APPROVED_FINAL',
                'EnvironmentPublishRequest',
                (string) $publishRequest->id,
                null,
                ['published_version' => $release->published_version, 'approval_count' => $result['approval_count']],
                $request->user()
            );
            $eventLogger->log(
                $environment,
                'PUBLISH_APPROVED_FINAL',
                $request->user(),
                $updatedRequest,
                null,
                ['published_version' => $release->published_version]
            );

            return back()->with('status', "Final approval received. Published {$environment->key} v{$release->published_version}.");
        }

        $auditLogger->log(
            'PUBLISH_APPROVED_STEP',
            'EnvironmentPublishRequest',
            (string) $publishRequest->id,
            null,
            ['approval_count' => $result['approval_count'], 'required_approvals' => $result['required_approvals']],
            $request->user()
        );
        $eventLogger->log(
            $environment,
            'PUBLISH_APPROVED_STEP',
            $request->user(),
            $updatedRequest,
            null,
            ['approval_count' => $result['approval_count'], 'required_approvals' => $result['required_approvals']]
        );

        return back()->with('status', "Approval recorded ({$result['approval_count']}/{$result['required_approvals']}).");
    }

    public function reject(
        Project $project,
        Environment $environment,
        EnvironmentPublishRequest $publishRequest,
        EnvironmentReleaseService $releaseService,
        PublishRequestNotificationService $notificationService,
        AuditLogger $auditLogger,
        EnvironmentReleaseEventLogger $eventLogger,
        Request $request
    ) {
        $this->authorize('manage-project', $project);
        abort_unless(
            $environment->project_id === $project->id &&
            $publishRequest->project_id === $project->id &&
            $publishRequest->environment_id === $environment->id &&
            $publishRequest->status === 'PENDING',
            404
        );

        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $updated = $releaseService->rejectRequest($publishRequest, $request->user(), $data['note'] ?? null);
        $notificationService->notifyRejected($updated->load(['project', 'environment', 'requestedBy']), $request->user());

        $auditLogger->log(
            'PUBLISH_REJECTED',
            'EnvironmentPublishRequest',
            (string) $updated->id,
            null,
            $updated->toArray(),
            $request->user()
        );
        $eventLogger->log(
            $environment,
            'PUBLISH_REJECTED',
            $request->user(),
            $updated,
            null,
            ['note' => $updated->note]
        );

        return back()->with('status', 'Publish request rejected.');
    }

    public function publish(
        Project $project,
        Environment $environment,
        EnvironmentReleaseService $releaseService,
        ConfigCacheVersionService $cacheVersionService,
        AuditLogger $auditLogger,
        EnvironmentReleaseEventLogger $eventLogger,
        Request $request
    ) {
        $this->authorize('manage-project', $project);
        abort_unless($environment->project_id === $project->id, 404);

        abort_unless($environment->key !== 'prod', 422, 'Production publish must go through request approval');

        if ($environment->key === 'prod') {
            $this->requireBreakGlass($request, 'prod publish');
        }

        $release = $releaseService->publish($environment, $request->user());
        $cacheVersionService->bump($project->id, $environment->id);

        $auditLogger->log(
            'ENVIRONMENT_PUBLISHED',
            'Environment',
            (string) $environment->id,
            null,
            ['published_version' => $release->published_version, 'draft_version' => $release->draft_version],
            $request->user()
        );
        $eventLogger->log(
            $environment,
            'ENVIRONMENT_PUBLISHED_DIRECT',
            $request->user(),
            null,
            null,
            ['published_version' => $release->published_version]
        );

        return back()->with('status', "Published {$environment->key} v{$release->published_version}.");
    }

    public function rollback(
        Project $project,
        Environment $environment,
        EnvironmentReleaseSnapshot $snapshot,
        EnvironmentReleaseService $releaseService,
        ConfigCacheVersionService $cacheVersionService,
        AuditLogger $auditLogger,
        EnvironmentReleaseEventLogger $eventLogger,
        Request $request
    ) {
        $this->authorize('manage-project', $project);
        abort_unless(
            $environment->project_id === $project->id &&
            $snapshot->project_id === $project->id &&
            $snapshot->environment_id === $environment->id,
            404
        );

        $this->requireBreakGlass($request, 'rollback');

        $release = $releaseService->rollback($environment, $snapshot, $request->user());
        $cacheVersionService->bump($project->id, $environment->id);

        $auditLogger->log(
            'ENVIRONMENT_ROLLBACK',
            'Environment',
            (string) $environment->id,
            null,
            ['rolled_to_snapshot_version' => $snapshot->version, 'new_published_version' => $release->published_version],
            $request->user()
        );
        $eventLogger->log(
            $environment,
            'ENVIRONMENT_ROLLBACK',
            $request->user(),
            null,
            $snapshot,
            [
                'rolled_to_snapshot_version' => $snapshot->version,
                'new_published_version' => $release->published_version,
            ]
        );

        return back()->with('status', "Rollback complete on {$environment->key}. New version v{$release->published_version}.");
    }

    private function requireBreakGlass(Request $request, string $action): void
    {
        $environment = $request->route('environment');
        if ($environment instanceof Environment) {
            $policy = EnvironmentPolicy::query()
                ->where('project_id', $environment->project_id)
                ->where('environment_id', $environment->id)
                ->first();
            if ($policy && ! $policy->require_break_glass) {
                return;
            }
        }

        $token = strtoupper((string) $request->input('break_glass', ''));
        if ($token === 'CONFIRM') {
            return;
        }

        throw ValidationException::withMessages([
            'break_glass' => "Type CONFIRM to execute {$action}.",
        ]);
    }
}
