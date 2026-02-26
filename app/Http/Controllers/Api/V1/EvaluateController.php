<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EvaluateRequest;
use App\Models\Environment;
use App\Services\FlagEvaluationService;

class EvaluateController extends Controller
{
    public function __invoke(EvaluateRequest $request, FlagEvaluationService $service)
    {
        $apiKey = $request->attributes->get('api_key');
        $project = $apiKey->project;
        $environment = Environment::query()
            ->where('project_id', $project->id)
            ->where('key', $request->string('environment'))
            ->first();

        if (! $environment) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Unknown environment for this project.',
                    'details' => [['field' => 'environment', 'message' => 'Not found']],
                ],
            ], 400);
        }

        $results = $service->evaluateMany(
            $project,
            $environment,
            $request->input('flags', []),
            $request->input('user.key'),
            $request->input('user.context', []),
            'published'
        );

        return response()->json([
            'results' => $results,
            'meta' => [
                'config_version' => $service->configVersion($project, $environment),
                'environment' => $environment->key,
                'project' => $project->name,
            ],
        ]);
    }
}
