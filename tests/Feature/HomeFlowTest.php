<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_is_redirected_to_first_accessible_project(): void
    {
        $user = User::factory()->create(['role' => 'VIEWER']);
        $project = Project::query()->create(['name' => 'storefront']);
        ProjectMembership::query()->create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'VIEWER',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('admin.projects.show', $project, false));
    }
}
