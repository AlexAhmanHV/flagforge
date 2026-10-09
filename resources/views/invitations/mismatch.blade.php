<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wrong account | FlagForge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app-body">
    <div class="public-shell">
        <header class="public-topbar">
            <div class="public-brand">
                <h1>FlagForge</h1>
                <small>Invitation</small>
            </div>
            <div class="public-actions">
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Log Out</button>
                </form>
            </div>
        </header>
        <main class="public-content">
            <section class="card">
                <h2>This invitation is for a different email</h2>
                <p class="muted">You're logged in as <strong>{{ auth()->user()->email }}</strong>, but this invitation to join "{{ $invitation->project->name }}" was sent to <strong>{{ $invitation->email }}</strong>. Log out and sign in with that address to accept it.</p>
            </section>
        </main>
    </div>
</body>
</html>
