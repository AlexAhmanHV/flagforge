<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEnvironmentPolicyRequest;
use App\Models\Environment;
use App\Models\EnvironmentPolicy;
use App\Models\Project;
use App\Services\AuditLogger;

class EnvironmentPolicyController extends Controller
{
    public function upsert(
        Project $project,
        Environment $environment,
        UpdateEnvironmentPolicyRequest $request,
        AuditLogger $auditLogger
    ) {
        $this->authorize('manage-project', $project);
        abort_unless($environment->project_id === $project->id, 404);

        $policy = EnvironmentPolicy::query()->firstOrCreate([
            'project_id' => $project->id,
            'environment_id' => $environment->id,
        ], [
            'required_approvals' => $environment->key === 'prod'
                ? max(2, (int) config('flagforge.approval.prod_required_approvals', 2))
                : 1,
            'require_two_person_for_critical' => true,
            'require_break_glass' => true,
        ]);

        $before = $policy->toArray();
        $policy->update([
            'required_approvals' => (int) $request->integer('required_approvals'),
            'require_two_person_for_critical' => $request->boolean('require_two_person_for_critical'),
            'require_break_glass' => $request->boolean('require_break_glass'),
        ]);

        $auditLogger->log(
            'ENVIRONMENT_POLICY_UPDATED',
            'EnvironmentPolicy',
            (string) $policy->id,
            $before,
            $policy->fresh()->toArray(),
            $request->user()
        );

        return back()->with('status', "Policy updated for {$environment->key}.");
    }
}
