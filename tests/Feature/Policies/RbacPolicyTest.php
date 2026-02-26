<?php

namespace Tests\Feature\Policies;

use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RbacPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_cannot_edit_flags(): void
    {
        $viewer = User::factory()->create(['role' => 'VIEWER']);
        $project = Project::query()->create(['name' => 'storefront']);
        ProjectMembership::query()->create([
            'project_id' => $project->id,
            'user_id' => $viewer->id,
            'role' => 'VIEWER',
        ]);

        $this->assertFalse(Gate::forUser($viewer)->allows('edit-project', $project));
    }

    public function test_editor_can_edit_flags(): void
    {
        $editor = User::factory()->create(['role' => 'VIEWER']);
        $project = Project::query()->create(['name' => 'storefront']);
        ProjectMembership::query()->create([
            'project_id' => $project->id,
            'user_id' => $editor->id,
            'role' => 'EDITOR',
        ]);

        $this->assertTrue(Gate::forUser($editor)->allows('edit-project', $project));
    }
}
