@extends('layouts.admin')

@section('content')
    <h2>Profile</h2>
    <p class="muted">Manage your account's profile information, password, and account deletion.</p>

    <div class="stack">
        <div class="card">
            <h3>Profile Information</h3>
            <p class="muted">Update your account's name and email address.</p>

            @if ($mustVerifyEmail && ! $errors->has('email') && auth()->user()->email_verified_at === null)
                <div class="status">
                    Your email address is unverified.
                    <form class="inline" method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit">Resend verification email</button>
                    </form>
                </div>
            @endif

            @if (session('status') === 'profile-updated')
                <div class="status">Profile updated.</div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('patch')
                <label>Name
                    <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required autocomplete="name">
                </label>
                <label>Email
                    <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="username">
                </label>
                <button type="submit">Save</button>
            </form>
        </div>

        <div class="card">
            <h3>Update Password</h3>
            <p class="muted">Ensure your account is using a long, random password to stay secure.</p>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('put')
                <label>Current Password
                    <input type="password" name="current_password" autocomplete="current-password">
                </label>
                <label>New Password
                    <input type="password" name="password" autocomplete="new-password">
                </label>
                <label>Confirm Password
                    <input type="password" name="password_confirmation" autocomplete="new-password">
                </label>
                <button type="submit">Save</button>
            </form>
        </div>

        <div class="card">
            <h3>Delete Account</h3>
            <p class="muted">Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.</p>

            <form method="POST" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Are you sure you want to delete your account? This cannot be undone.');">
                @csrf
                @method('delete')
                <label>Password
                    <input type="password" name="password" required autocomplete="current-password">
                </label>
                <button type="submit">Delete Account</button>
            </form>
        </div>
    </div>
@endsection
