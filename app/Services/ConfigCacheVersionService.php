<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\Cache;

class ConfigCacheVersionService
{
    public function getVersion(int $projectId, int $environmentId): int
    {
        return (int) Cache::get($this->key($projectId, $environmentId), 1);
    }

    public function bump(int $projectId, ?int $environmentId = null): void
    {
        if ($environmentId !== null) {
            $this->bumpSingle($projectId, $environmentId);

            return;
        }

        Project::query()
            ->with('environments:id,project_id')
            ->find($projectId)
            ?->environments
            ->each(fn ($env) => $this->bumpSingle($projectId, (int) $env->id));
    }

    private function bumpSingle(int $projectId, int $environmentId): void
    {
        $key = $this->key($projectId, $environmentId);
        $next = ((int) Cache::get($key, 1)) + 1;
        Cache::forever($key, $next);
    }

    private function key(int $projectId, int $environmentId): string
    {
        return "ff:config:version:{$projectId}:{$environmentId}";
    }
}
