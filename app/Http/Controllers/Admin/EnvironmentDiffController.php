<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Environment;
use App\Models\Project;
use App\Services\EnvironmentDiffService;

class EnvironmentDiffController extends Controller
{
    public function show(Project $project, Environment $environment, EnvironmentDiffService $diffService)
    {
        $this->authorize('view-project', $project);
        abort_unless($environment->project_id === $project->id, 404);

        return view('admin.environments.diff', [
            'project' => $project,
            'environment' => $environment,
            'diff' => $diffService->diff($environment),
        ]);
    }
}
