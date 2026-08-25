<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invitation not found | FlagForge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
    <div class="shell">
        <header class="topbar">
            <div class="brand">
                <h1>FlagForge</h1>
                <small>Invitation</small>
            </div>
        </header>
        <main class="content">
            <section class="card">
                <h2>This invitation link isn't valid</h2>
                <p class="muted">It may have already been accepted, revoked, or it expired (invitations are valid for 7 days). Ask whoever invited you to send a new one.</p>
                <p><a href="{{ route('login') }}">Go to login</a></p>
            </section>
        </main>
    </div>
</body>
</html>
