<?php

namespace App\Services;

use App\Jobs\WarmCompiledConfigJob;
use App\Models\Environment;
use App\Models\EnvironmentRelease;
use App\Models\Project;
use Illuminate\Support\Facades\Cache;

class FlagEvaluationService
{
    public function evaluateMany(
        Project $project,
        Environment $environment,
        array $flagKeys,
        string $userKey,
        array $context = [],
        string $stage = 'published'
    ): array {
        $start = microtime(true);
        $compiled = $this->compiledConfig($project, $environment, $stage);
        $results = [];

        foreach ($flagKeys as $flagKey) {
            $results[$flagKey] = $this->evaluateSingle($compiled, $flagKey, $userKey, $context);
        }

        app(EvaluationTelemetryService::class)->recordEvaluation(
            (microtime(true) - $start) * 1000,
            count($flagKeys),
            $environment->key,
            $project->name
        );

        return $results;
    }

    public function configVersion(Project $project, Environment $environment, string $stage = 'published'): int
    {
        $release = EnvironmentRelease::query()->firstOrCreate(
            ['environment_id' => $environment->id],
            ['draft_version' => 1, 'published_version' => 1]
        );

        return $stage === 'draft' ? $release->draft_version : $release->published_version;
    }

    public function compiledConfig(Project $project, Environment $environment, string $stage = 'published'): array
    {
        $isPublished = $stage !== 'draft';
        $releaseVersion = $this->configVersion($project, $environment, $stage);
        $cacheVersion = app(ConfigCacheVersionService::class)->getVersion($project->id, $environment->id);
        $cacheKey = "ff:compiled:{$project->id}:{$environment->id}:{$stage}:rv{$releaseVersion}:cv{$cacheVersion}";

        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            app(EvaluationTelemetryService::class)->cacheHit();

            return $cached;
        }

        app(EvaluationTelemetryService::class)->cacheMiss();
        $shouldWarmOnMiss = (bool) config('flagforge.performance.warm_on_miss', true);
        if ($shouldWarmOnMiss) {
            $warmLockKey = "ff:warm:queued:{$project->id}:{$environment->id}";
            if (Cache::add($warmLockKey, 1, now()->addSeconds(30))) {
                WarmCompiledConfigJob::dispatch($project->id, $environment->id);
            }
        }

        $compiled = Cache::remember($cacheKey, now()->addSeconds(45), function () use ($project, $environment, $isPublished) {
            $flags = $project->flags()
                ->with([
                    'rules' => fn ($q) => $q->where('environment_id', $environment->id)->where('is_published', $isPublished),
                    'targets' => fn ($q) => $q->where('environment_id', $environment->id)->where('is_published', $isPublished),
                ])
                ->orderBy('key')
                ->get();

            $segmentRules = \App\Models\FlagSegmentRule::query()
                ->with(['segment.members' => fn ($q) => $q->select('id', 'segment_id', 'user_key'), 'segment:id,name'])
                ->where('environment_id', $environment->id)
                ->where('is_published', $isPublished)
                ->whereIn('flag_id', $flags->pluck('id'))
                ->orderBy('priority')
                ->orderBy('id')
                ->get();
            $flagKeysById = $flags->pluck('key', 'id');

            $rulesByFlag = $flags->mapWithKeys(function ($flag) {
                $rule = $flag->rules->first();

                return [$flag->key => [
                    'id' => $flag->id,
                    'key' => $flag->key,
                    'archived' => ! is_null($flag->archived_at),
                    'rule' => $rule ? [
                        'enabled' => (bool) $rule->enabled,
                        'rollout_percentage' => (int) $rule->rollout_percentage,
                        'salt' => $rule->salt,
                        'conditions' => $rule->conditions ?? [],
                    ] : null,
                    'targets' => $flag->targets->mapWithKeys(fn ($target) => [$target->user_key => (bool) $target->value])->all(),
                    'segment_rules' => [],
                ]];
            })->all();

            foreach ($segmentRules as $segmentRule) {
                $flagKey = $flagKeysById[$segmentRule->flag_id] ?? null;
                if (! $flagKey) {
                    continue;
                }

                $rulesByFlag[$flagKey]['segment_rules'][] = [
                    'id' => (int) $segmentRule->id,
                    'segment_id' => (int) $segmentRule->segment_id,
                    'name' => $segmentRule->segment->name,
                    'value' => (bool) $segmentRule->value,
                    'priority' => (int) $segmentRule->priority,
                    'member_set' => array_fill_keys($segmentRule->segment->members->pluck('user_key')->all(), true),
                ];
            }

            return $rulesByFlag;
        });

        return $compiled;
    }

    private function evaluateSingle(array $compiled, string $flagKey, string $userKey, array $context): array
    {
        $flag = $compiled[$flagKey] ?? null;
        if (! $flag) {
            return ['value' => false, 'reason' => 'FLAG_NOT_FOUND'];
        }

        if ($flag['archived']) {
            return ['value' => false, 'reason' => 'ARCHIVED'];
        }

        $rule = $flag['rule'];
        if (! $rule || ! $rule['enabled']) {
            return ['value' => false, 'reason' => 'DISABLED'];
        }

        if (! $this->matchesConditions($rule['conditions'] ?? [], $context)) {
            return ['value' => false, 'reason' => 'CONDITION_MISMATCH'];
        }

        if (array_key_exists($userKey, $flag['targets'])) {
            return ['value' => $flag['targets'][$userKey], 'reason' => 'TARGET'];
        }

        foreach ($flag['segment_rules'] as $segmentRule) {
            if (isset($segmentRule['member_set'][$userKey])) {
                return ['value' => $segmentRule['value'], 'reason' => 'SEGMENT:'.$segmentRule['name']];
            }
        }

        $rollout = max(0, min(100, (int) $rule['rollout_percentage']));
        if ($rollout === 0) {
            return ['value' => false, 'reason' => 'ROLLOUT_0'];
        }

        $bucket = $this->bucket($rule['salt'], $userKey);

        return [
            'value' => $bucket < $rollout,
            'reason' => 'ROLLOUT_'.$rollout,
        ];
    }

    private function matchesConditions(array $conditions, array $context): bool
    {
        if ($conditions === []) {
            return true;
        }

        if (isset($conditions['country']) && (($context['country'] ?? null) !== $conditions['country'])) {
            return false;
        }

        if (isset($conditions['device']) && (($context['device'] ?? null) !== $conditions['device'])) {
            return false;
        }

        $appVersion = $context['app_version'] ?? null;
        if (isset($conditions['app_version_min']) && (! $appVersion || version_compare((string) $appVersion, (string) $conditions['app_version_min'], '<'))) {
            return false;
        }
        if (isset($conditions['app_version_max']) && (! $appVersion || version_compare((string) $appVersion, (string) $conditions['app_version_max'], '>'))) {
            return false;
        }

        if (isset($conditions['attributes']) && is_array($conditions['attributes'])) {
            foreach ($conditions['attributes'] as $key => $value) {
                if (($context['attributes'][$key] ?? null) !== $value) {
                    return false;
                }
            }
        }

        return true;
    }

    private function bucket(string $salt, string $userKey): int
    {
        $hash = hash('sha256', $salt.':'.$userKey);
        $first = substr($hash, 0, 8);

        return hexdec($first) % 100;
    }
}
