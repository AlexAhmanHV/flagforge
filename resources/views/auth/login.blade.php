<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Sign In | FlagForge</title>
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
            <ul class="login-points">
                <li>Project-scoped API keys and audit trails</li>
                <li>Stable rollout hashing and segment targeting</li>
                <li>RBAC-aware admin workflows for teams</li>
            </ul>
        </section>

        <section class="login-panel card">
            <h2>Sign In</h2>
            <p class="muted">Log in to access your FlagForge admin workspace.</p>

            @if ($status)
                <div class="status">{{ $status }}</div>
            @endif

            @if($errors->any())
                <div class="error">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="login-form" method="POST" action="{{ route('login') }}">
                @csrf
                <label>Email
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@company.com">
                </label>
                <label>Password
                    <input type="password" name="password" required autocomplete="current-password" placeholder="Your password">
                </label>
                <label class="checkline">
                    <input type="checkbox" name="remember">
                    Remember me
                </label>
                <button type="submit" class="login-submit">Sign In</button>
            </form>

            @if($canResetPassword)
                <p class="login-help"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
            @endif
        </section>
    </div>
</body>
</html>
