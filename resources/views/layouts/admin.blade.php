<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        @hasSection('title')
            @yield('title') · FlagForge
        @else
            FlagForge
        @endif
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app-body">
    @php
        $authUser = auth()->user();
        $currentProject = request()->route('project');
        if (is_numeric($currentProject) && $authUser) {
            $currentProject = \App\Models\Project::query()->find($currentProject);
        }
        $hasProject = $currentProject instanceof \App\Models\Project;
        $projectRole = null;
        if ($authUser && $hasProject) {
            $projectRole = $authUser->memberships()->where('project_id', $currentProject->id)->value('role');
        }
        $globalRole = strtoupper((string) ($authUser?->role ?? ''));
        $roleVariant = static fn (?string $role): string => match (strtoupper((string) $role)) {
            'ADMIN' => 'role-admin',
            'EDITOR' => 'role-editor',
            'VIEWER' => 'role-viewer',
            default => 'neutral',
        };
        $link = static function (string $href, string $label, bool $active): string {
            $class = $active ? 'nav-link is-active' : 'nav-link';
            $current = $active ? ' aria-current="page"' : '';

            return '<a class="'.$class.'"'.$current.' href="'.e($href).'">'.e($label).'</a>';
        };
    @endphp

    <div class="app" id="app">
        <div class="mobile-bar">
            <span class="sidebar-brand"><span class="sidebar-brand-mark" aria-hidden="true"></span>FlagForge</span>
            <button type="button" class="btn btn-secondary btn-sm" aria-controls="sidebar" aria-expanded="false"
                    onclick="var a=document.getElementById('app');var o=a.classList.toggle('nav-open');this.setAttribute('aria-expanded',o)">Menu</button>
        </div>
        <script>
            document.addEventListener('keydown', function (e) {
                var a = document.getElementById('app');
                if (e.key !== 'Escape' || !a.classList.contains('nav-open')) return;
                a.classList.remove('nav-open');
                var b = a.querySelector('[aria-controls="sidebar"]');
                b.setAttribute('aria-expanded', 'false');
                b.focus();
            });
        </script>

        <aside class="sidebar" id="sidebar">
            <a class="sidebar-brand" href="{{ route('admin.projects.index') }}"><span class="sidebar-brand-mark" aria-hidden="true"></span>FlagForge</a>

            <nav class="nav-group" aria-label="Main">
                {!! $link(route('admin.projects.index'), 'Projects', request()->routeIs('admin.projects.index')) !!}
                {!! $link(route('admin.audit.index'), 'Audit Log', request()->routeIs('admin.audit.*')) !!}
                {!! $link(route('admin.observability.index'), 'Observability', request()->routeIs('admin.observability.*')) !!}
            </nav>

            @if($hasProject)
                <nav class="nav-group" aria-label="Project">
                    <span class="nav-group-label">Project · <span class="mono">{{ $currentProject->name }}</span></span>
                    {!! $link(route('admin.projects.show', $currentProject), 'Overview', request()->routeIs('admin.projects.show', 'admin.environments.*', 'admin.publish-requests.*')) !!}
                    {!! $link(route('admin.flags.index', $currentProject), 'Flags', request()->routeIs('admin.flags.*', 'admin.rules.*', 'admin.targets.*', 'admin.variants.*', 'admin.segment-rules.*')) !!}
                    {!! $link(route('admin.segments.index', $currentProject), 'Segments', request()->routeIs('admin.segments.*')) !!}
                    {!! $link(route('admin.api-keys.index', $currentProject), 'API Keys', request()->routeIs('admin.api-keys.*')) !!}
                    {!! $link(route('admin.webhooks.index', $currentProject), 'Webhooks', request()->routeIs('admin.webhooks.*')) !!}
                    {!! $link(route('admin.members.index', $currentProject), 'Members', request()->routeIs('admin.members.*')) !!}
                </nav>
            @endif

            @if($authUser)
                <div class="sidebar-footer">
                    <a class="sidebar-user" href="{{ route('profile.edit') }}">{{ $authUser->email }}</a>
                    <div class="cluster">
                        <x-badge :variant="$roleVariant($globalRole)">GLOBAL: {{ $globalRole ?: 'UNKNOWN' }}</x-badge>
                        @if($projectRole)
                            <x-badge :variant="$roleVariant($projectRole)">PROJECT: {{ strtoupper($projectRole) }}</x-badge>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Log out</button>
                    </form>
                </div>
            @endif
        </aside>

        <main class="main">
            <div class="main-inner">
                @if(session('status'))
                    <div class="flash flash-success" role="status">
                        <span>{{ session('status') }}</span>
                        <button type="button" class="flash-close" aria-label="Dismiss" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="flash flash-error" role="alert">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="flash-close" aria-label="Dismiss" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
