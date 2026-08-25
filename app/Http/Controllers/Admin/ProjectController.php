<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Models\EnvironmentPolicy;
use App\Models\EnvironmentPublishRequest;
use App\Models\EnvironmentRelease;
use App\Models\EnvironmentReleaseEvent;
use App\Models\EnvironmentReleaseSnapshot;
use App\Models\FlagRule;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Services\AuditLogger;

class ProjectController extends Controller
{
    public function index()
    {
        $this->authorize('view-admin');

        $user = request()->user();
        $query = Project::query()->latest();

        if (! $user->isAdmin()) {
            $query->whereIn('id', $user->memberships()->select('project_id'));
        }

        return view('admin.projects.index', [
            'projects' => $query->get(),
        ]);
    }

    public function store(StoreProjectRequest $request, AuditLogger $auditLogger)
    {
        $project = Project::query()->create($request->validated());
        $environments = $project->environments()->createMany([
            ['key' => 'dev', 'name' => 'Development'],
            ['key' => 'staging', 'name' => 'Staging'],
            ['key' => 'prod', 'name' => 'Production'],
        ]);
        foreach ($environments as $environment) {
            EnvironmentRelease::query()->firstOrCreate(
                ['environment_id' => $environment->id],
                ['draft_version' => 1, 'published_version' => 1]
            );
        }
        ProjectMembership::query()->updateOrCreate(
            ['project_id' => $project->id, 'user_id' => $request->user()->id],
            ['role' => 'ADMIN']
        );

        $auditLogger->log(
            'PROJECT_CREATED',
            'Project',
            (string) $project->id,
            null,
            $project->toArray(),
            $request->user()
        );

        return redirect()->route('admin.projects.show', $project)->with('status', 'Project created.');
    }

    public function show(Project $project)
    {
        $this->authorize('view-project', $project);

        $hasFlags = $project->flags()->exists();
        $hasEnabledRule = FlagRule::query()
            ->whereHas('flag', fn ($query) => $query->where('project_id', $project->id))
            ->where('enabled', true)
            ->exists();
        $hasApiKey = $project->apiKeys()->exists();

        return view('admin.projects.show', [
            'project' => $project->load('environments.release'),
            'onboarding' => [
                'has_flags' => $hasFlags,
                'has_enabled_rule' => $hasEnabledRule,
                'has_api_key' => $hasApiKey,
                'complete' => $hasFlags && $hasEnabledRule && $hasApiKey,
            ],
            'releases' => EnvironmentRelease::query()
                ->whereIn('environment_id', $project->environments->pluck('id'))
                ->get()
                ->keyBy('environment_id'),
            'pendingRequests' => EnvironmentPublishRequest::query()
                ->with(['requestedBy', 'reviewedBy', 'publishedBy'])
                ->withCount('approvals')
                ->where('project_id', $project->id)
                ->latest('id')
                ->get()
                ->groupBy('environment_id'),
            'policies' => EnvironmentPolicy::query()
                ->where('project_id', $project->id)
                ->get()
                ->keyBy('environment_id'),
            'snapshots' => EnvironmentReleaseSnapshot::query()
                ->where('project_id', $project->id)
                ->latest('version')
                ->get()
                ->groupBy('environment_id'),
            'releaseEvents' => EnvironmentReleaseEvent::query()
                ->with(['actor', 'environment'])
                ->where('project_id', $project->id)
                ->latest('id')
                ->limit(50)
                ->get(),
        ]);
    }
}
