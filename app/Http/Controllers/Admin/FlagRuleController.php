<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateFlagRuleRequest;
use App\Models\Environment;
use App\Models\FeatureFlag;
use App\Models\FlagRule;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;
use App\Services\EnvironmentReleaseService;

class FlagRuleController extends Controller
{
    public function update(
        Project $project,
        FeatureFlag $flag,
        FlagRule $rule,
        UpdateFlagRuleRequest $request,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService,
        EnvironmentReleaseService $releaseService
    ) {
        $this->authorize('edit-project', $project);

        abort_unless($flag->project_id === $project->id && $rule->flag_id === $flag->id, 404);
        $environment = Environment::query()->where('project_id', $project->id)->whereKey($rule->environment_id)->firstOrFail();
        $releaseService->ensureDraftExists($environment);

        $draftRule = FlagRule::query()->firstOrCreate(
            ['flag_id' => $flag->id, 'environment_id' => $rule->environment_id, 'is_published' => false],
            [
                'enabled' => $rule->enabled,
                'rollout_percentage' => $rule->rollout_percentage,
                'salt' => $rule->salt,
                'default_value' => $rule->default_value,
                'conditions' => $rule->conditions,
                'updated_by_user_id' => $request->user()->id,
            ]
        );

        $before = $draftRule->toArray();
        $conditions = collect($request->input('conditions', []))
            ->map(function ($value) {
                if (is_array($value)) {
                    return collect($value)
                        ->filter(fn ($item) => $item !== null && $item !== '')
                        ->all();
                }

                return $value;
            })
            ->filter(fn ($value) => $value !== null && $value !== '' && $value !== [])
            ->all();
        $draftRule->update([
            'enabled' => $request->boolean('enabled'),
            'rollout_percentage' => (int) $request->integer('rollout_percentage'),
            'default_value' => $flag->isString() ? $request->input('default_value') ?: null : null,
            'conditions' => $conditions !== [] ? $conditions : null,
            'updated_by_user_id' => $request->user()->id,
        ]);

        $cacheVersionService->bump($project->id, $draftRule->environment_id);
        $auditLogger->log('RULE_UPDATED_DRAFT', 'FlagRule', (string) $draftRule->id, $before, $draftRule->fresh()->toArray(), $request->user());

        return back()->with('status', 'Rule updated.');
    }

    public function regenerateSalt(
        Project $project,
        FeatureFlag $flag,
        FlagRule $rule,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService,
        EnvironmentReleaseService $releaseService
    ) {
        $this->authorize('edit-project', $project);

        abort_unless($flag->project_id === $project->id && $rule->flag_id === $flag->id, 404);
        $environment = Environment::query()->where('project_id', $project->id)->whereKey($rule->environment_id)->firstOrFail();
        $releaseService->ensureDraftExists($environment);
        $draftRule = FlagRule::query()->firstOrCreate(
            ['flag_id' => $flag->id, 'environment_id' => $rule->environment_id, 'is_published' => false],
            [
                'enabled' => $rule->enabled,
                'rollout_percentage' => $rule->rollout_percentage,
                'salt' => $rule->salt,
                'default_value' => $rule->default_value,
                'conditions' => $rule->conditions,
                'updated_by_user_id' => request()->user()->id,
            ]
        );

        $before = $draftRule->toArray();
        $draftRule->update([
            'salt' => bin2hex(random_bytes(8)),
            'updated_by_user_id' => request()->user()->id,
        ]);

        $cacheVersionService->bump($project->id, $draftRule->environment_id);
        $auditLogger->log('RULE_SALT_REGENERATED_DRAFT', 'FlagRule', (string) $draftRule->id, $before, $draftRule->fresh()->toArray(), request()->user());

        return back()->with('status', 'Salt regenerated.');
    }
}
