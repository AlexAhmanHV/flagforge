<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Environment;
use App\Services\FlagEvaluationService;
use Illuminate\Http\Request;

class ConfigController extends Controller
{
    public function __invoke(Request $request, FlagEvaluationService $service)
    {
        $request->validate([
            'environment' => ['required', 'string', 'in:dev,staging,prod'],
            'user_key' => ['required', 'string'],
            'context' => ['nullable', 'array'],
        ]);

        $apiKey = $request->attributes->get('api_key');
        $project = $apiKey->project;
        $environment = Environment::query()
            ->where('project_id', $project->id)
            ->where('key', $request->string('environment'))
            ->firstOrFail();

        $flags = $project->flags()->pluck('key')->all();

        return response()->json([
            'results' => $service->evaluateMany(
                $project,
                $environment,
                $flags,
                $request->string('user_key')->toString(),
                $request->input('context', []),
                'published'
            ),
            'meta' => [
                'config_version' => $service->configVersion($project, $environment),
                'environment' => $environment->key,
                'project' => $project->name,
            ],
        ]);
    }
}
