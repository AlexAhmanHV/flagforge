<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PublishRequestNotificationMail;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectMembershipController extends Controller
{
    public function index(Project $project)
    {
        $this->authorize('view-project', $project);

        return view('admin.members.index', [
            'project' => $project,
            'memberships' => $project->memberships()->with('user')->get(),
            'invitations' => $project->invitations()->pending()->latest()->get(),
        ]);
    }

    public function store(Project $project, Request $request, AuditLogger $auditLogger)
    {
        $this->authorize('manage-project', $project);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(['ADMIN', 'EDITOR', 'VIEWER'])],
        ]);

        $existingUser = User::query()->where('email', $data['email'])->first();

        if ($existingUser) {
            if ($project->memberships()->where('user_id', $existingUser->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'This person is already a member of this project.']);
            }

            ProjectMembership::query()->create([
                'project_id' => $project->id,
                'user_id' => $existingUser->id,
                'role' => $data['role'],
            ]);

            $auditLogger->log('MEMBER_ADDED', 'ProjectMembership', (string) $existingUser->id, null, $data, $request->user());

            Mail::to($existingUser->email)->queue(new PublishRequestNotificationMail(
                "You've been added to {$project->name}",
                'New project access',
                "{$request->user()->email} added you to \"{$project->name}\" on FlagForge as {$data['role']}.",
                route('admin.projects.show', $project),
                'Open project'
            ));

            return back()->with('status', "{$existingUser->email} added to the project.");
        }

        $invitation = $project->invitations()->create([
            'email' => $data['email'],
            'role' => $data['role'],
            'token' => bin2hex(random_bytes(32)),
            'invited_by_user_id' => $request->user()->id,
            'expires_at' => now()->addDays(7),
        ]);

        $auditLogger->log('MEMBER_INVITED', 'ProjectInvitation', (string) $invitation->id, null, $data, $request->user());

        Mail::to($invitation->email)->queue(new PublishRequestNotificationMail(
            "You're invited to join {$project->name}",
            'Project invitation',
            "{$request->user()->email} invited you to join \"{$project->name}\" on FlagForge as {$data['role']}. This invitation expires in 7 days.",
            route('invitations.show', $invitation->token),
            'Accept invitation'
        ));

        return back()->with('status', "Invitation sent to {$invitation->email}.");
    }

    public function updateRole(Project $project, ProjectMembership $membership, Request $request, AuditLogger $auditLogger)
    {
        $this->authorize('manage-project', $project);
        abort_unless($membership->project_id === $project->id, 404);

        $data = $request->validate([
            'role' => ['required', Rule::in(['ADMIN', 'EDITOR', 'VIEWER'])],
        ]);

        $this->guardAgainstRemovingLastAdmin($project, $membership, $data['role']);

        $before = $membership->toArray();
        $membership->update(['role' => $data['role']]);
        $auditLogger->log('MEMBER_ROLE_UPDATED', 'ProjectMembership', (string) $membership->id, $before, $membership->fresh()->toArray(), $request->user());

        return back()->with('status', 'Member role updated.');
    }

    public function destroy(Project $project, ProjectMembership $membership, Request $request, AuditLogger $auditLogger)
    {
        $this->authorize('manage-project', $project);
        abort_unless($membership->project_id === $project->id, 404);

        $this->guardAgainstRemovingLastAdmin($project, $membership, null);

        $auditLogger->log('MEMBER_REMOVED', 'ProjectMembership', (string) $membership->id, $membership->toArray(), null, $request->user());
        $membership->delete();

        return back()->with('status', 'Member removed.');
    }

    public function destroyInvitation(Project $project, ProjectInvitation $invitation, Request $request, AuditLogger $auditLogger)
    {
        $this->authorize('manage-project', $project);
        abort_unless($invitation->project_id === $project->id, 404);

        $auditLogger->log('INVITATION_REVOKED', 'ProjectInvitation', (string) $invitation->id, ['email' => $invitation->email], null, $request->user());
        $invitation->delete();

        return back()->with('status', 'Invitation revoked.');
    }

    /**
     * Refuse to demote or remove a project's last ADMIN, so a project can
     * never end up with zero people able to manage it.
     */
    private function guardAgainstRemovingLastAdmin(Project $project, ProjectMembership $membership, ?string $newRole): void
    {
        if ($membership->role !== 'ADMIN' || $newRole === 'ADMIN') {
            return;
        }

        $otherAdmins = $project->memberships()->where('role', 'ADMIN')->where('id', '!=', $membership->id)->exists();
        if (! $otherAdmins) {
            throw ValidationException::withMessages(['role' => 'A project must keep at least one admin.']);
        }
    }
}
