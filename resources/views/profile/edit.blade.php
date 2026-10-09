@extends('layouts.admin')

@section('content')
    <x-page-header title="Profile" description="Manage your account's profile information, password, and account deletion." :breadcrumbs="['Profile' => null]" />

        <x-card title="Profile Information">
            <p class="muted">Update your account's name and email address.</p>

            @if ($mustVerifyEmail && ! $errors->has('email') && auth()->user()->email_verified_at === null)
                <div class="flash">
                    Your email address is unverified.
                    <form class="inline" method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Resend verification email</button>
                    </form>
                </div>
            @endif

            @if (session('status') === 'profile-updated')
                <div class="flash flash-success">Profile updated.</div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="form-stack">
                @csrf
                @method('patch')
                <div class="field">
                    <label class="field-label" for="profile-name">Name</label>
                    <input id="profile-name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required autocomplete="name" @error('name') aria-invalid="true" @enderror>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label class="field-label" for="profile-email">Email</label>
                    <input id="profile-email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="username" @error('email') aria-invalid="true" @enderror>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div><button type="submit" class="btn btn-primary">Save</button></div>
            </form>
        </x-card>

        <x-card title="Update Password">
            <p class="muted">Ensure your account is using a long, random password to stay secure.</p>

            <form method="POST" action="{{ route('password.update') }}" class="form-stack">
                @csrf
                @method('put')
                <div class="field">
                    <label class="field-label" for="current-password">Current Password</label>
                    <input id="current-password" type="password" name="current_password" autocomplete="current-password" @error('current_password') aria-invalid="true" @enderror>
                    @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label class="field-label" for="new-password">New Password</label>
                    <input id="new-password" type="password" name="password" autocomplete="new-password" @error('password') aria-invalid="true" @enderror>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label class="field-label" for="confirm-password">Confirm Password</label>
                    <input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password">
                </div>
                <div><button type="submit" class="btn btn-primary">Save</button></div>
            </form>
        </x-card>

        <x-card title="Delete Account">
            <p class="muted">Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.</p>

            <form method="POST" action="{{ route('profile.destroy') }}" class="form-stack" onsubmit="return confirm('Are you sure you want to delete your account? This cannot be undone.');">
                @csrf
                @method('delete')
                <div class="field">
                    <label class="field-label" for="delete-password">Password</label>
                    <input id="delete-password" type="password" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" @enderror>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div><button type="submit" class="btn btn-danger">Delete Account</button></div>
            </form>
        </x-card>
@endsection
