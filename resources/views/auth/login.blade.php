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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app-body login-page">
    <div class="login-shell">
        @include('auth.partials.hero')

        <section class="login-panel card">
            <h2>Sign In</h2>
            <p class="muted">Log in to access your FlagForge admin workspace.</p>

            @if ($status)
                <div class="flash flash-success">{{ $status }}</div>
            @endif

            @if($errors->any())
                <div class="flash flash-error" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(config('flagforge.demo_mode'))
                <div class="demo-hint">
                    <strong>This is a live portfolio demo.</strong>
                    Log in with <code>admin@flagforge.local</code> / <code>password</code> — full admin access, read-only intent.
                </div>
            @endif

            <form class="login-form" method="POST" action="{{ route('login') }}">
                @csrf
                <div class="field">
                    <label class="field-label" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@company.com">
                </div>
                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Your password">
                </div>
                <label class="checkbox"><input type="checkbox" name="remember"> Remember me</label>
                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>

            @if($canResetPassword)
                <p class="login-help"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
            @endif
        </section>
    </div>
</body>
</html>
