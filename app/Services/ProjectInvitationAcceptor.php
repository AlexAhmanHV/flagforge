<?php

namespace App\Services;

use App\Models\ProjectInvitation;
use App\Models\ProjectMembership;
use App\Models\User;

class ProjectInvitationAcceptor
{
    /**
     * Accept a pending invitation for the given user.
     *
     * $requireEmailMatch is true for an already-authenticated user clicking
     * an invite link (don't silently add someone to a project meant for a
     * different address), and false right after registration (the user just
     * came from the invite link, so trust the flow regardless of which
     * email they chose to register with).
     */
    public function accept(ProjectInvitation $invitation, User $user, bool $requireEmailMatch): bool
    {
        if (! $invitation->isAcceptable()) {
            return false;
        }

        if ($requireEmailMatch && strcasecmp($invitation->email, $user->email) !== 0) {
            return false;
        }

        ProjectMembership::query()->updateOrCreate(
            ['project_id' => $invitation->project_id, 'user_id' => $user->id],
            ['role' => $invitation->role]
        );

        $invitation->update(['accepted_at' => now()]);

        return true;
    }
}
