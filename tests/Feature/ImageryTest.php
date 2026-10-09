<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Support\Imagery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImageryTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_covers_are_stable_per_project_and_cycle_through_the_pool(): void
    {
        $this->assertSame(Imagery::projectCover(3), Imagery::projectCover(3));
        $this->assertSame('/images/projects/cover-1-thumb.webp', Imagery::projectCover(1)['thumb']);
        $this->assertSame('/images/projects/cover-1-banner.webp', Imagery::projectCover(1)['banner']);
        $this->assertSame(Imagery::projectCover(1), Imagery::projectCover(1 + Imagery::PROJECT_COVER_COUNT));
    }

    public function test_every_bundled_image_exists_on_disk(): void
    {
        $paths = [Imagery::STATUS_BANNER, Imagery::EMPTY_PROJECTS];
        foreach (range(1, Imagery::PROJECT_COVER_COUNT) as $id) {
            $paths = [...$paths, ...array_values(Imagery::projectCover($id))];
        }
        foreach (range(1, Imagery::AUTH_HERO_COUNT) as $n) {
            $paths[] = "/images/auth/hero-{$n}.webp";
        }

        foreach ($paths as $path) {
            $this->assertFileExists(public_path(ltrim($path, '/')));
        }
    }

    public function test_login_page_shows_a_hero_photo(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(Imagery::authHero(), false);
    }

    public function test_projects_list_shows_a_cover_thumbnail_per_project(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $user = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'ADMIN']);

        $this->actingAs($user)
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee(Imagery::projectCover($project->id)['thumb'], false)
            ->assertSee('loading="lazy"', false);

        $this->actingAs($user)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee(Imagery::projectCover($project->id)['banner'], false);
    }

    public function test_projects_list_shows_an_illustration_when_empty(): void
    {
        $user = User::factory()->create(['role' => 'VIEWER']);

        $this->actingAs($user)
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee(Imagery::EMPTY_PROJECTS, false);
    }

    public function test_status_page_has_a_banner(): void
    {
        $this->get('/status')
            ->assertOk()
            ->assertSee(Imagery::STATUS_BANNER, false);
    }
}
