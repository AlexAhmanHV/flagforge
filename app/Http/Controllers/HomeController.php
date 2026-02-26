<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $query = Project::query()->latest('updated_at');
        if (! $user->isAdmin()) {
            $query->whereIn('id', $user->memberships()->select('project_id'));
        }

        $project = $query->first();
        if ($project) {
            return redirect()->route('admin.projects.show', $project);
        }

        return redirect()->route('admin.projects.index')
            ->with('status', 'No projects found. Create one to get started.');
    }
}
