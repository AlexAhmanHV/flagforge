<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FlagForge Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
    @php
        $authUser = auth()->user();
        $currentProject = request()->route('project');
        if (is_numeric($currentProject) && $authUser) {
            $currentProject = \App\Models\Project::query()->find($currentProject);
        }
        $projectRole = null;
        if ($authUser && $currentProject instanceof \App\Models\Project) {
            $projectRole = $authUser->memberships()
                ->where('project_id', $currentProject->id)
                ->value('role');
        }
        $globalRole = strtoupper((string) ($authUser?->role ?? ''));
        $roleToClass = static fn (?string $role): string => match (strtoupper((string) $role)) {
            'ADMIN' => 'admin',
            'EDITOR' => 'editor',
            'VIEWER' => 'viewer',
            default => 'default',
        };
        $isProjects = request()->routeIs('admin.projects.*', 'admin.flags.*', 'admin.segments.*', 'admin.api-keys.*', 'admin.environments.*', 'admin.publish-requests.*');
        $isAudit = request()->routeIs('admin.audit.*');
        $isObservability = request()->routeIs('admin.observability.*');
        $isDashboard = request()->routeIs('dashboard');
    @endphp
    <div class="shell">
        <header class="topbar">
            <div class="brand">
                <h1>FlagForge</h1>
                <small>Feature Control Plane</small>
            </div>
            <div class="topbar-right">
                <nav class="nav">
                    <a class="{{ $isProjects ? 'active' : '' }}" aria-current="{{ $isProjects ? 'page' : 'false' }}" href="{{ route('admin.projects.index') }}">Projects</a>
                    <a class="{{ $isAudit ? 'active' : '' }}" aria-current="{{ $isAudit ? 'page' : 'false' }}" href="{{ route('admin.audit.index') }}">Audit Log</a>
                    <a class="{{ $isObservability ? 'active' : '' }}" aria-current="{{ $isObservability ? 'page' : 'false' }}" href="{{ route('admin.observability.index') }}">Observability</a>
                    <a class="{{ $isDashboard ? 'active' : '' }}" aria-current="{{ $isDashboard ? 'page' : 'false' }}" href="{{ route('dashboard') }}">Dashboard</a>
                    <form class="inline" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Log Out</button>
                    </form>
                </nav>
                @if($authUser)
                    <div class="user-meta">
                        <strong>{{ $authUser->email }}</strong>
                        <div class="row">
                            <span class="pill role-{{ $roleToClass($globalRole) }}">GLOBAL: {{ $globalRole ?: 'UNKNOWN' }}</span>
                            @if($projectRole)
                                <span class="pill role-{{ $roleToClass($projectRole) }}">PROJECT: {{ strtoupper($projectRole) }}</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </header>

        <main class="content">
            @if(session('status'))
                <div class="status">{{ session('status') }}</div>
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

            <section class="card">
                @yield('content')
            </section>
        </main>
    </div>
</body>
</html>
