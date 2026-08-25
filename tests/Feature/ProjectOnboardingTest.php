<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\FeatureFlag;
use App\Models\FlagRule;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Support\ApiKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(Project $project): User
    {
        $user = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'ADMIN']);

        return $user;
    }

    public function test_a_fresh_project_shows_the_getting_started_checklist(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $admin = $this->actingAdmin($project);

        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Getting started')
            ->assertSee('Create a flag');
    }

    public function test_checklist_disappears_once_all_three_steps_are_done(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        $admin = $this->actingAdmin($project);

        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => false,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt',
        ]);
        $plain = ApiKeyGenerator::generatePlaintext();
        ApiKey::query()->create([
            'project_id' => $project->id,
            'name' => 'test',
            'prefix' => ApiKeyGenerator::prefix($plain),
            'key_hash' => ApiKeyGenerator::hash($plain),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertDontSee('Getting started');
    }
}
