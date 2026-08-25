<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ProjectInvitation;
use App\Services\ProjectInvitationAcceptor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create()
    {
        return view('auth.login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, ProjectInvitationAcceptor $acceptor): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $token = $request->session()->pull('pending_invitation_token');
        if ($token) {
            $invitation = ProjectInvitation::query()->with('project')->where('token', $token)->first();
            if ($invitation && $acceptor->accept($invitation, $request->user(), requireEmailMatch: true)) {
                return redirect()->route('admin.projects.show', $invitation->project)
                    ->with('status', "You've joined {$invitation->project->name}.");
            }
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
