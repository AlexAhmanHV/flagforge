<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFeatureFlagRequest;
use App\Http\Requests\Admin\UpdateFeatureFlagRequest;
use App\Models\FeatureFlag;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;

class FeatureFlagController extends Controller
{
    public function index(Project $project)
    {
        $this->authorize('view-project', $project);

        return view('admin.flags.index', [
            'project' => $project,
            'flags' => $project->flags()->latest()->get(),
        ]);
    }

    public function store(Project $project, StoreFeatureFlagRequest $request, AuditLogger $auditLogger, ConfigCacheVersionService $cacheVersionService)
    {
        $this->authorize('edit-project', $project);

        $payload = $request->validated();
        $flag = $project->flags()->create([
            'key' => $payload['key'],
            'description' => $payload['description'] ?? null,
            'type' => $payload['type'],
            'is_critical' => (bool) ($payload['is_critical'] ?? false),
        ]);

        foreach ($project->environments as $environment) {
            $flag->rules()->create([
                'environment_id' => $environment->id,
                'is_published' => true,
                'enabled' => false,
                'rollout_percentage' => 0,
                'salt' => bin2hex(random_bytes(8)),
                'updated_by_user_id' => $request->user()->id,
            ]);
            $flag->rules()->create([
                'environment_id' => $environment->id,
                'is_published' => false,
                'enabled' => false,
                'rollout_percentage' => 0,
                'salt' => bin2hex(random_bytes(8)),
                'updated_by_user_id' => $request->user()->id,
            ]);
            $cacheVersionService->bump($project->id, $environment->id);
        }

        $auditLogger->log('FLAG_CREATED', 'FeatureFlag', (string) $flag->id, null, $flag->toArray(), $request->user());

        return redirect()->route('admin.flags.show', [$project, $flag])->with('status', 'Flag created.');
    }

    public function show(Project $project, FeatureFlag $flag)
    {
        $this->authorize('view-project', $project);

        abort_unless($flag->project_id === $project->id, 404);

        return view('admin.flags.show', [
            'project' => $project->load('environments'),
            'flag' => $flag->load(['project.segments.members', 'project.segments']),
            'rules' => \App\Models\FlagRule::query()->with('environment')->where('flag_id', $flag->id)->where('is_published', false)->orderBy('environment_id')->get(),
            'publishedRules' => \App\Models\FlagRule::query()->with('environment')->where('flag_id', $flag->id)->where('is_published', true)->orderBy('environment_id')->get(),
            'targets' => \App\Models\FlagTarget::query()->with('environment')->where('flag_id', $flag->id)->where('is_published', false)->orderBy('environment_id')->get(),
            'publishedTargets' => \App\Models\FlagTarget::query()->with('environment')->where('flag_id', $flag->id)->where('is_published', true)->orderBy('environment_id')->get(),
            'segmentRules' => \App\Models\FlagSegmentRule::query()
                ->with(['segment', 'environment'])
                ->where('flag_id', $flag->id)
                ->where('is_published', false)
                ->orderBy('priority')
                ->orderBy('id')
                ->get(),
            'publishedSegmentRules' => \App\Models\FlagSegmentRule::query()
                ->with(['segment', 'environment'])
                ->where('flag_id', $flag->id)
                ->where('is_published', true)
                ->orderBy('priority')
                ->orderBy('id')
                ->get(),
            'variants' => \App\Models\FlagVariant::query()->with('environment')->where('flag_id', $flag->id)->where('is_published', false)->orderBy('environment_id')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(Project $project, FeatureFlag $flag, UpdateFeatureFlagRequest $request, AuditLogger $auditLogger, ConfigCacheVersionService $cacheVersionService)
    {
        $this->authorize('edit-project', $project);

        abort_unless($flag->project_id === $project->id, 404);
        $before = $flag->toArray();
        $archived = $request->boolean('archived');

        $flag->update([
            'description' => $request->input('description'),
            'archived_at' => $archived ? now() : null,
            'is_critical' => $request->boolean('is_critical'),
        ]);

        $project->environments->each(fn ($env) => $cacheVersionService->bump($project->id, $env->id));
        $auditLogger->log('FLAG_UPDATED', 'FeatureFlag', (string) $flag->id, $before, $flag->fresh()->toArray(), $request->user());

        return back()->with('status', 'Flag updated.');
    }
}
