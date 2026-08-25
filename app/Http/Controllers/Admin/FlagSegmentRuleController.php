<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFlagSegmentRuleRequest;
use App\Models\FeatureFlag;
use App\Models\FlagSegmentRule;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;
use App\Services\EnvironmentReleaseService;

class FlagSegmentRuleController extends Controller
{
    public function store(
        Project $project,
        FeatureFlag $flag,
        StoreFlagSegmentRuleRequest $request,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService,
        EnvironmentReleaseService $releaseService
    ) {
        $this->authorize('edit-project', $project);
        abort_unless($flag->project_id === $project->id, 404);
        $environment = $project->environments()->whereKey($request->integer('environment_id'))->firstOrFail();
        abort_unless($project->segments()->whereKey($request->integer('segment_id'))->exists(), 422);
        $releaseService->ensureDraftExists($environment);

        $rule = FlagSegmentRule::query()->updateOrCreate([
            'flag_id' => $flag->id,
            'environment_id' => $request->integer('environment_id'),
            'segment_id' => $request->integer('segment_id'),
            'is_published' => false,
        ], array_merge(
            $flag->isString()
                ? ['value' => null, 'string_value' => $request->string('string_value')->toString()]
                : ['value' => $request->boolean('value'), 'string_value' => null],
            ['priority' => (int) $request->integer('priority', 100)]
        ));

        $cacheVersionService->bump($project->id, $rule->environment_id);
        $auditLogger->log('SEGMENT_RULE_ADDED', 'FlagSegmentRule', (string) $rule->id, null, $rule->toArray(), $request->user());

        return back()->with('status', 'Segment rule saved.');
    }

    public function destroy(
        Project $project,
        FeatureFlag $flag,
        FlagSegmentRule $segmentRule,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService
    ) {
        $this->authorize('edit-project', $project);
        abort_unless($flag->project_id === $project->id && $segmentRule->flag_id === $flag->id && ! $segmentRule->is_published, 404);

        $before = $segmentRule->toArray();
        $id = (string) $segmentRule->id;
        $environmentId = $segmentRule->environment_id;
        $segmentRule->delete();

        $cacheVersionService->bump($project->id, $environmentId);
        $auditLogger->log('SEGMENT_RULE_REMOVED', 'FlagSegmentRule', $id, $before, null, request()->user());

        return back()->with('status', 'Segment rule removed.');
    }
}
