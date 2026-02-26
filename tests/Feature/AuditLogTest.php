<?php

namespace Tests\Feature;

use App\Models\FeatureFlag;
use App\Models\FlagRule;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_updating_rule_creates_audit_log_entry(): void
    {
        $editor = User::factory()->create(['role' => 'EDITOR']);
        $project = Project::query()->create(['name' => 'storefront']);
        ProjectMembership::query()->create([
            'project_id' => $project->id,
            'user_id' => $editor->id,
            'role' => 'EDITOR',
        ]);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        $rule = FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'enabled' => false,
            'rollout_percentage' => 0,
            'salt' => 'seed-salt',
        ]);

        $this->actingAs($editor)->patch(route('admin.rules.update', [$project, $flag, $rule]), [
            'enabled' => true,
            'rollout_percentage' => 25,
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'RULE_UPDATED_DRAFT',
            'entity_type' => 'FlagRule',
            'actor_user_id' => $editor->id,
        ]);

        $log = \App\Models\AuditLog::query()->latest('id')->first();
        $this->assertNotNull($log?->checksum);
    }
}
