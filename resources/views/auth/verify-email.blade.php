<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Verify Email | FlagForge</title>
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
            <h2>Verify Email</h2>
            <p class="muted">Thanks for signing up! Before getting started, please verify your email address by clicking the link we just emailed to you. If you didn't receive the email, we'll gladly send another.</p>

            @if (session('status') == 'verification-link-sent')
                <div class="status">A new verification link has been sent to the email address you provided during registration.</div>
            @endif

            <form class="login-form" method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="login-submit">Resend Verification Email</button>
            </form>

            <form class="login-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="login-submit">Log Out</button>
            </form>
        </section>
    </div>
</body>
</html>
