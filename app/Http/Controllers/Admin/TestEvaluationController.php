<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Environment;
use App\Models\Project;
use App\Services\EnvironmentReleaseService;
use App\Services\FlagEvaluationService;
use Illuminate\Http\Request;

class TestEvaluationController extends Controller
{
    public function __invoke(Project $project, Request $request, FlagEvaluationService $service, EnvironmentReleaseService $releaseService)
    {
        $this->authorize('view-project', $project);

        $data = $request->validate([
            'environment' => ['required', 'string', 'in:dev,staging,prod'],
            'user_key' => ['required', 'string'],
            'mode' => ['nullable', 'in:published,draft'],
            'context' => ['nullable', 'array'],
        ]);

        $environment = Environment::query()
            ->where('project_id', $project->id)
            ->where('key', $data['environment'])
            ->firstOrFail();
        if (($data['mode'] ?? 'published') === 'draft') {
            $releaseService->ensureDraftExists($environment);
        }

        $results = $service->evaluateMany(
            $project,
            $environment,
            $project->flags()->pluck('key')->all(),
            $data['user_key'],
            $data['context'] ?? [],
            $data['mode'] ?? 'published'
        );

        return back()->with('evaluation_results', [
            'mode' => $data['mode'] ?? 'published',
            'results' => $results,
            'config_version' => $service->configVersion($project, $environment, $data['mode'] ?? 'published'),
        ]);
    }
}
