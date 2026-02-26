<?php

namespace App\Jobs;

use App\Models\Environment;
use App\Models\Project;
use App\Services\FlagEvaluationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class WarmCompiledConfigJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(
        public int $projectId,
        public int $environmentId
    ) {}

    public function handle(FlagEvaluationService $evaluationService): void
    {
        $project = Project::query()->find($this->projectId);
        $environment = Environment::query()->find($this->environmentId);
        if (! $project || ! $environment || $environment->project_id !== $project->id) {
            return;
        }

        $evaluationService->compiledConfig($project, $environment, 'published');
        $evaluationService->compiledConfig($project, $environment, 'draft');
    }
}
