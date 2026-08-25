<?php

namespace App\Services;

use App\Models\Environment;
use App\Models\FlagRule;
use App\Models\FlagSegmentRule;
use App\Models\FlagTarget;
use App\Models\User;

class EnvironmentDiffService
{
    public function diff(Environment $environment): array
    {
        $rules = $this->diffRules($environment);
        $targets = $this->diffTargets($environment);
        $segmentRules = $this->diffSegmentRules($environment);

        return [
            'summary' => [
                'rules' => count($rules),
                'targets' => count($targets),
                'segment_rules' => count($segmentRules),
                'total_changes' => count($rules) + count($targets) + count($segmentRules),
            ],
            'rules' => $rules,
            'targets' => $targets,
            'segment_rules' => $segmentRules,
        ];
    }

    private function diffRules(Environment $environment): array
    {
        $published = FlagRule::query()->with('flag:id,key')->where('environment_id', $environment->id)->where('is_published', true)->get()->keyBy('flag_id');
        $draft = FlagRule::query()->with('flag:id,key')->where('environment_id', $environment->id)->where('is_published', false)->get()->keyBy('flag_id');
        $actorById = User::query()
            ->whereIn('id', $draft->pluck('updated_by_user_id')->filter()->unique()->values())
            ->pluck('email', 'id');

        $changes = [];
        foreach ($draft as $flagId => $rule) {
            $pub = $published->get($flagId);
            if (! $pub) {
                $changes[] = [
                    'flag_id' => $flagId,
                    'flag_key' => $rule->flag?->key,
                    'type' => 'ADDED_DRAFT',
                    'changed_by' => $actorById[$rule->updated_by_user_id] ?? null,
                    'draft' => $rule->toArray(),
                    'published' => null,
                ];

                continue;
            }

            if (
                $pub->enabled !== $rule->enabled ||
                $pub->rollout_percentage !== $rule->rollout_percentage ||
                $pub->salt !== $rule->salt ||
                $pub->default_value !== $rule->default_value ||
                json_encode($pub->conditions) !== json_encode($rule->conditions)
            ) {
                $changes[] = [
                    'flag_id' => $flagId,
                    'flag_key' => $rule->flag?->key,
                    'type' => 'CHANGED',
                    'changed_by' => $actorById[$rule->updated_by_user_id] ?? null,
                    'draft' => $rule->toArray(),
                    'published' => $pub->toArray(),
                ];
            }
        }

        return $changes;
    }

    private function diffTargets(Environment $environment): array
    {
        $published = FlagTarget::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', true)
            ->with('flag:id,key')
            ->get()
            ->keyBy(fn (FlagTarget $t) => "{$t->flag_id}:{$t->user_key}");
        $draft = FlagTarget::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', false)
            ->with('flag:id,key')
            ->get()
            ->keyBy(fn (FlagTarget $t) => "{$t->flag_id}:{$t->user_key}");

        $changes = [];
        foreach ($draft as $key => $target) {
            $pub = $published->get($key);
            if (! $pub) {
                $changes[] = ['key' => $key, 'flag_key' => $target->flag?->key, 'type' => 'ADDED_DRAFT', 'draft' => $target->toArray(), 'published' => null];

                continue;
            }

            if ($pub->value !== $target->value || $pub->string_value !== $target->string_value) {
                $changes[] = ['key' => $key, 'flag_key' => $target->flag?->key, 'type' => 'CHANGED', 'draft' => $target->toArray(), 'published' => $pub->toArray()];
            }
        }

        foreach ($published as $key => $target) {
            if (! $draft->has($key)) {
                $changes[] = ['key' => $key, 'flag_key' => $target->flag?->key, 'type' => 'REMOVED_IN_DRAFT', 'draft' => null, 'published' => $target->toArray()];
            }
        }

        return $changes;
    }

    private function diffSegmentRules(Environment $environment): array
    {
        $published = FlagSegmentRule::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', true)
            ->with(['flag:id,key', 'segment:id,name'])
            ->get()
            ->keyBy(fn (FlagSegmentRule $r) => "{$r->flag_id}:{$r->segment_id}");
        $draft = FlagSegmentRule::query()
            ->where('environment_id', $environment->id)
            ->where('is_published', false)
            ->with(['flag:id,key', 'segment:id,name'])
            ->get()
            ->keyBy(fn (FlagSegmentRule $r) => "{$r->flag_id}:{$r->segment_id}");

        $changes = [];
        foreach ($draft as $key => $rule) {
            $pub = $published->get($key);
            if (! $pub) {
                $changes[] = [
                    'key' => $key,
                    'flag_key' => $rule->flag?->key,
                    'segment' => $rule->segment?->name,
                    'type' => 'ADDED_DRAFT',
                    'draft' => $rule->toArray(),
                    'published' => null,
                ];

                continue;
            }

            if ($pub->value !== $rule->value || $pub->string_value !== $rule->string_value || $pub->priority !== $rule->priority) {
                $changes[] = [
                    'key' => $key,
                    'flag_key' => $rule->flag?->key,
                    'segment' => $rule->segment?->name,
                    'type' => 'CHANGED',
                    'draft' => $rule->toArray(),
                    'published' => $pub->toArray(),
                ];
            }
        }

        foreach ($published as $key => $rule) {
            if (! $draft->has($key)) {
                $changes[] = [
                    'key' => $key,
                    'flag_key' => $rule->flag?->key,
                    'segment' => $rule->segment?->name,
                    'type' => 'REMOVED_IN_DRAFT',
                    'draft' => null,
                    'published' => $rule->toArray(),
                ];
            }
        }

        return $changes;
    }
}
