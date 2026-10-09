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
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app-body login-page">
    <div class="login-shell">
        @include('auth.partials.hero')

        <section class="login-panel card">
            <h2>Reset Password</h2>
            <p class="muted">Choose a new password for your account.</p>

            @if($errors->any())
                <div class="flash flash-error" role="alert">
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
                <div class="field">
                    <label class="field-label" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autofocus autocomplete="username" placeholder="you@company.com">
                </div>
                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Your new password">
                </div>
                <div class="field">
                    <label class="field-label" for="password_confirmation">Confirm Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm your new password">
                </div>
                <button type="submit" class="btn btn-primary">Reset Password</button>
            </form>
        </section>
    </div>
</body>
</html>
