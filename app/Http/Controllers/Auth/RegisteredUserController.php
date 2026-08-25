<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ProjectInvitation;
use App\Models\User;
use App\Services\ProjectInvitationAcceptor;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, ProjectInvitationAcceptor $acceptor): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        $token = $request->session()->pull('pending_invitation_token');
        if ($token) {
            $invitation = ProjectInvitation::query()->with('project')->where('token', $token)->first();
            if ($invitation && $acceptor->accept($invitation, $user, requireEmailMatch: false)) {
                return redirect()->route('admin.projects.show', $invitation->project)
                    ->with('status', "You've joined {$invitation->project->name}.");
            }
        }

        return redirect(route('dashboard', absolute: false));
    }
}
