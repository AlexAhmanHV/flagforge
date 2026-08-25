<?php

namespace Tests\Feature;

use App\Mail\PublishRequestNotificationMail;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProjectMembershipTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(Project $project): User
    {
        $user = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'ADMIN']);

        return $user;
    }

    public function test_adding_an_existing_user_by_email_creates_membership_immediately(): void
    {
        Mail::fake();
        $project = Project::query()->create(['name' => 'storefront']);
        $admin = $this->actingAdmin($project);
        $existingUser = User::factory()->create(['role' => 'VIEWER']);

        $this->actingAs($admin)
            ->post(route('admin.members.store', $project), ['email' => $existingUser->email, 'role' => 'EDITOR'])
            ->assertRedirect();

        $this->assertDatabaseHas('project_memberships', [
            'project_id' => $project->id,
            'user_id' => $existingUser->id,
            'role' => 'EDITOR',
        ]);
        Mail::assertQueued(PublishRequestNotificationMail::class);
    }

    public function test_adding_an_unknown_email_creates_a_pending_invitation(): void
    {
        Mail::fake();
        $project = Project::query()->create(['name' => 'storefront']);
        $admin = $this->actingAdmin($project);

        $this->actingAs($admin)
            ->post(route('admin.members.store', $project), ['email' => 'newperson@example.com', 'role' => 'VIEWER'])
            ->assertRedirect();

        $invitation = ProjectInvitation::query()->where('email', 'newperson@example.com')->firstOrFail();
        $this->assertSame($project->id, $invitation->project_id);
        $this->assertNotEmpty($invitation->token);
        $this->assertNull($invitation->accepted_at);
        Mail::assertQueued(PublishRequestNotificationMail::class);
    }

    public function test_cannot_add_someone_who_is_already_a_member(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $admin = $this->actingAdmin($project);

        $this->actingAs($admin)
            ->post(route('admin.members.store', $project), ['email' => $admin->email, 'role' => 'VIEWER'])
            ->assertSessionHasErrors('email');
    }

    public function test_a_guest_accepting_an_invitation_link_is_sent_to_register_and_joins_after(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $invitation = $project->invitations()->create([
            'email' => 'invitee@example.com',
            'role' => 'EDITOR',
            'token' => 'test-token-123',
            'expires_at' => now()->addDays(7),
        ]);

        $this->get(route('invitations.show', $invitation->token))
            ->assertRedirect(route('register'));

        $this->assertSame('test-token-123', session('pending_invitation_token'));

        $this->post(route('register'), [
            'name' => 'Invitee',
            'email' => 'invitee@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.projects.show', $project));

        $user = User::query()->where('email', 'invitee@example.com')->firstOrFail();
        $this->assertDatabaseHas('project_memberships', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'EDITOR',
        ]);
        $this->assertNotNull($invitation->fresh()->accepted_at);
    }

    public function test_a_logged_in_user_with_matching_email_accepts_immediately(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $user = User::factory()->create(['email' => 'member@example.com', 'role' => 'VIEWER']);
        $invitation = $project->invitations()->create([
            'email' => 'member@example.com',
            'role' => 'ADMIN',
            'token' => 'test-token-456',
            'expires_at' => now()->addDays(7),
        ]);

        $this->actingAs($user)
            ->get(route('invitations.show', $invitation->token))
            ->assertRedirect(route('admin.projects.show', $project));

        $this->assertDatabaseHas('project_memberships', [
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => 'ADMIN',
        ]);
    }

    public function test_a_logged_in_user_with_a_different_email_sees_a_mismatch_page(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $user = User::factory()->create(['email' => 'someone-else@example.com', 'role' => 'VIEWER']);
        $invitation = $project->invitations()->create([
            'email' => 'member@example.com',
            'role' => 'ADMIN',
            'token' => 'test-token-789',
            'expires_at' => now()->addDays(7),
        ]);

        $this->actingAs($user)
            ->get(route('invitations.show', $invitation->token))
            ->assertOk()
            ->assertSee('different email');

        $this->assertDatabaseMissing('project_memberships', [
            'project_id' => $project->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_an_expired_invitation_link_shows_invalid(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $invitation = $project->invitations()->create([
            'email' => 'late@example.com',
            'role' => 'VIEWER',
            'token' => 'expired-token',
            'expires_at' => now()->subDay(),
        ]);

        $this->get(route('invitations.show', $invitation->token))
            ->assertOk()
            ->assertSee('This invitation link');
    }

    public function test_cannot_remove_the_last_admin_of_a_project(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $admin = $this->actingAdmin($project);
        $membership = ProjectMembership::query()->where('project_id', $project->id)->where('user_id', $admin->id)->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.members.destroy', [$project, $membership]))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('project_memberships', ['id' => $membership->id]);
    }

    public function test_can_remove_a_member_when_another_admin_remains(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $admin = $this->actingAdmin($project);
        $secondAdmin = User::factory()->create(['role' => 'VIEWER']);
        $secondMembership = ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $secondAdmin->id, 'role' => 'ADMIN']);

        $this->actingAs($admin)
            ->delete(route('admin.members.destroy', [$project, $secondMembership]))
            ->assertRedirect();

        $this->assertDatabaseMissing('project_memberships', ['id' => $secondMembership->id]);
    }
}
