<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Confirm Password | FlagForge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app-body login-page">
    <div class="login-shell">
        @include('auth.partials.hero')

        <section class="login-panel card">
            <h2>Confirm Password</h2>
            <p class="muted">This is a secure area. Please confirm your password before continuing.</p>

            @if($errors->any())
                <div class="flash flash-error" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="login-form" method="POST" action="{{ route('password.confirm') }}">
                @csrf
                <div class="field">
                    <label class="field-label" for="password">Password</label>
                    <input id="password" type="password" name="password" required autofocus autocomplete="current-password" placeholder="Your password">
                </div>
                <button type="submit" class="btn btn-primary">Confirm</button>
            </form>
        </section>
    </div>
</body>
</html>
