<?php

namespace App\Http\Controllers;

use App\Models\ProjectInvitation;
use App\Services\ProjectInvitationAcceptor;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function show(string $token, Request $request, ProjectInvitationAcceptor $acceptor)
    {
        $invitation = ProjectInvitation::query()->with('project')->where('token', $token)->first();

        if (! $invitation || ! $invitation->isAcceptable()) {
            return view('invitations.invalid');
        }

        $user = $request->user();
        if ($user) {
            $accepted = $acceptor->accept($invitation, $user, requireEmailMatch: true);
            if ($accepted) {
                return redirect()->route('admin.projects.show', $invitation->project)
                    ->with('status', "You've joined {$invitation->project->name}.");
            }

            return view('invitations.mismatch', ['invitation' => $invitation]);
        }

        $request->session()->put('pending_invitation_token', $token);

        return redirect()->route('register')
            ->with('status', "Create an account with {$invitation->email} to join \"{$invitation->project->name}\", or log in if you already have one.");
    }
}
