<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Reset Password | FlagForge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login-page">
    <div class="login-shell">
        <section class="login-hero card">
            <p class="login-kicker">FLAGFORGE CONTROL PLANE</p>
            <h1>Ship features with control, not guesswork.</h1>
            <p class="muted">Manage rollouts, targeting, and environment safety from one place.</p>
        </section>

        <section class="login-panel card">
            <h2>Reset Password</h2>
            <p class="muted">Choose a new password for your account.</p>

            @if($errors->any())
                <div class="error">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="login-form" method="POST" action="{{ route('password.store') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label>Email
                    <input type="email" name="email" value="{{ old('email', $email) }}" required autofocus autocomplete="username" placeholder="you@company.com">
                </label>
                <label>Password
                    <input type="password" name="password" required autocomplete="new-password" placeholder="Your new password">
                </label>
                <label>Confirm Password
                    <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm your new password">
                </label>
                <button type="submit" class="login-submit">Reset Password</button>
            </form>
        </section>
    </div>
</body>
</html>
