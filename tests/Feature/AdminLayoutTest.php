<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function memberOf(Project $project): User
    {
        $user = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'ADMIN']);

        return $user;
    }

    public function test_sidebar_shows_global_links_and_marks_the_active_one(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('class="sidebar"', false)
            ->assertSee('href="'.route('admin.audit.index').'"', false)
            ->assertSee('href="'.route('admin.observability.index').'"', false)
            ->assertSee('class="nav-link is-active" aria-current="page" href="'.route('admin.projects.index').'"', false)
            ->assertDontSee('>Dashboard<', false)
            ->assertSee('css/app.css', false);
    }

    public function test_project_pages_get_a_project_section_in_the_sidebar(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->get(route('admin.flags.index', $project))
            ->assertOk()
            ->assertSee('storefront')
            ->assertSee('href="'.route('admin.projects.show', $project).'"', false)
            ->assertSee('class="nav-link is-active" aria-current="page" href="'.route('admin.flags.index', $project).'"', false)
            ->assertSee('href="'.route('admin.segments.index', $project).'"', false)
            ->assertSee('href="'.route('admin.api-keys.index', $project).'"', false)
            ->assertSee('href="'.route('admin.webhooks.index', $project).'"', false)
            ->assertSee('href="'.route('admin.members.index', $project).'"', false);
    }

    public function test_global_pages_have_no_project_section(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->get(route('admin.audit.index'))
            ->assertOk()
            ->assertDontSee('href="'.route('admin.segments.index', $project).'"', false);
    }

    public function test_status_flash_renders_as_a_dismissible_banner(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->withSession(['status' => 'Saved it.'])
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('class="flash flash-success"', false)
            ->assertSee('Saved it.');
    }
}
