<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use App\Models\FlagVariant;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;
use App\Services\EnvironmentReleaseService;
use Illuminate\Http\Request;

class FlagVariantController extends Controller
{
    public function store(
        Project $project,
        FeatureFlag $flag,
        Request $request,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService,
        EnvironmentReleaseService $releaseService
    ) {
        $this->authorize('edit-project', $project);
        abort_unless($flag->project_id === $project->id && $flag->isString(), 404);

        $data = $request->validate([
            'environment_id' => ['required', 'integer'],
            'value' => ['required', 'string', 'max:255'],
            'weight' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $environment = $project->environments()->whereKey($data['environment_id'])->firstOrFail();
        $releaseService->ensureDraftExists($environment);

        $variant = FlagVariant::query()->updateOrCreate(
            [
                'flag_id' => $flag->id,
                'environment_id' => $environment->id,
                'is_published' => false,
                'value' => $data['value'],
            ],
            ['weight' => $data['weight']]
        );

        $cacheVersionService->bump($project->id, $environment->id);
        $auditLogger->log('VARIANT_ADDED', 'FlagVariant', (string) $variant->id, null, $variant->toArray(), $request->user());

        return back()->with('status', 'Variant saved.');
    }

    public function destroy(
        Project $project,
        FeatureFlag $flag,
        FlagVariant $variant,
        AuditLogger $auditLogger,
        ConfigCacheVersionService $cacheVersionService
    ) {
        $this->authorize('edit-project', $project);
        abort_unless($flag->project_id === $project->id && $variant->flag_id === $flag->id && ! $variant->is_published, 404);

        $before = $variant->toArray();
        $environmentId = $variant->environment_id;
        $variant->delete();

        $cacheVersionService->bump($project->id, $environmentId);
        $auditLogger->log('VARIANT_REMOVED', 'FlagVariant', (string) $before['id'], $before, null, request()->user());

        return back()->with('status', 'Variant removed.');
    }
}
