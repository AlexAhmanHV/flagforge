<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFlagTargetRequest;
use App\Models\FeatureFlag;
use App\Models\FlagTarget;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;
use App\Services\EnvironmentReleaseService;

class FlagTargetController extends Controller
{
    public function store(
        Project $project,
        FeatureFlag $flag,
        StoreFlagTargetRequest $request,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService,
        EnvironmentReleaseService $releaseService
    ) {
        $this->authorize('edit-project', $project);

        abort_unless($flag->project_id === $project->id, 404);
        $environment = $project->environments()->whereKey($request->integer('environment_id'))->firstOrFail();
        $releaseService->ensureDraftExists($environment);

        $target = FlagTarget::query()->updateOrCreate(
            [
                'flag_id' => $flag->id,
                'environment_id' => $request->integer('environment_id'),
                'user_key' => $request->string('user_key')->toString(),
                'is_published' => false,
            ],
            $flag->isString()
                ? ['value' => null, 'string_value' => $request->string('string_value')->toString()]
                : ['value' => $request->boolean('value'), 'string_value' => null]
        );

        $cacheVersionService->bump($project->id, $target->environment_id);
        $auditLogger->log('TARGET_ADDED', 'FlagTarget', (string) $target->id, null, $target->toArray(), $request->user());

        return back()->with('status', 'Target saved.');
    }

    public function destroy(
        Project $project,
        FeatureFlag $flag,
        FlagTarget $target,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService
    ) {
        $this->authorize('edit-project', $project);
        abort_unless($flag->project_id === $project->id && $target->flag_id === $flag->id && ! $target->is_published, 404);
        $before = $target->toArray();
        $targetId = (string) $target->id;
        $target->delete();

        $cacheVersionService->bump($project->id, $target->environment_id);
        $auditLogger->log('TARGET_REMOVED', 'FlagTarget', $targetId, $before, null, request()->user());

        return back()->with('status', 'Target removed.');
    }
}
