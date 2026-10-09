<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FlagForge — System Status</title>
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
                <small>System Status</small>
            </div>
            <div class="public-actions">
                <nav class="public-nav">
                    <a class="btn btn-ghost btn-sm" href="{{ route('home') }}">Home</a>
                    <a class="btn btn-secondary btn-sm" href="{{ route('login') }}">Log In</a>
                </nav>
            </div>
        </header>

        <main class="public-content">
            <section class="card">
                <img class="status-banner" src="{{ \App\Support\Imagery::STATUS_BANNER }}" alt="" width="1600" height="400" decoding="async">
                <h2>How FlagForge works, in numbers</h2>
                <p>Live evaluation performance, cache efficiency, and audit-log integrity — the same signals the team watches internally, made public.</p>

                <h3>Evaluate performance (p95 SLO)</h3>
                <div class="status-grid">
                    <div class="status-tile">
                        <span class="status-tile-label">SLO target</span>
                        <span class="status-tile-value">{{ number_format($metrics['evaluate_p95_slo_ms'], 0) }} ms</span>
                    </div>
                    <div class="status-tile">
                        <span class="status-tile-label">Live p95 ({{ $metrics['latency_samples'] }} samples)</span>
                        <span class="status-tile-value">{{ $metrics['latency_p95_ms'] !== null ? number_format($metrics['latency_p95_ms'], 2).' ms' : 'n/a' }}</span>
                    </div>
                    <div class="status-tile">
                        <span class="status-tile-label">Live status</span>
                        <span class="badge badge-{{ strtolower($metrics['evaluate_slo_status']) }}">{{ $metrics['evaluate_slo_status'] }}</span>
                    </div>
                    @if($benchmark)
                        <div class="status-tile">
                            <span class="status-tile-label">Last benchmark p95 ({{ $benchmark['iterations'] }} iterations)</span>
                            <span class="status-tile-value">{{ number_format($benchmark['p95_ms'], 2) }} ms</span>
                        </div>
                        <div class="status-tile">
                            <span class="status-tile-label">Benchmark status</span>
                            <span class="badge badge-{{ strtolower($benchmark['slo_status']) }}">{{ $benchmark['slo_status'] }}</span>
                        </div>
                        <div class="status-tile">
                            <span class="status-tile-label">Benchmark ran</span>
                            <span class="status-tile-value">{{ \Illuminate\Support\Carbon::parse($benchmark['ran_at'])->diffForHumans() }}</span>
                        </div>
                    @else
                        <div class="status-tile">
                            <span class="status-tile-label">Last benchmark</span>
                            <span class="status-tile-value">no run yet</span>
                        </div>
                    @endif
                </div>

                <h3>Cache efficiency</h3>
                <div class="status-grid">
                    <div class="status-tile">
                        <span class="status-tile-label">Hit rate</span>
                        <span class="status-tile-value">{{ $metrics['cache_hit_rate'] !== null ? $metrics['cache_hit_rate'].'%' : 'n/a' }}</span>
                    </div>
                    <div class="status-tile">
                        <span class="status-tile-label">Hits / misses</span>
                        <span class="status-tile-value">{{ $metrics['cache_hits'] }} / {{ $metrics['cache_misses'] }}</span>
                    </div>
                    <div class="status-tile">
                        <span class="status-tile-label">Evaluate calls</span>
                        <span class="status-tile-value">{{ $metrics['evaluate_calls'] }}</span>
                    </div>
                </div>

                <h3>Audit log integrity</h3>
                <div class="status-grid">
                    @if($auditChain)
                        <div class="status-tile">
                            <span class="status-tile-label">Checksum chain</span>
                            <span class="badge badge-{{ $auditChain['status'] === 'VERIFIED' ? 'pass' : 'fail' }}">{{ $auditChain['status'] }}</span>
                        </div>
                        <div class="status-tile">
                            <span class="status-tile-label">Entries verified</span>
                            <span class="status-tile-value">{{ $auditChain['processed'] }}</span>
                        </div>
                        <div class="status-tile">
                            <span class="status-tile-label">Last verified</span>
                            <span class="status-tile-value">{{ \Illuminate\Support\Carbon::parse($auditChain['ran_at'])->diffForHumans() }}</span>
                        </div>
                    @else
                        <div class="status-tile">
                            <span class="status-tile-label">Checksum chain</span>
                            <span class="status-tile-value">not verified yet</span>
                        </div>
                    @endif
                </div>

                <h3>How this page is built</h3>
                <p>Every flag evaluation writes a rolling latency sample and a cache hit/miss counter (<code>EvaluationTelemetryService</code>); this page reads that live snapshot on every request. The benchmark and audit-chain figures come from <code>flagforge:benchmark:evaluate</code> and <code>flagforge:audit:verify-chain</code>, two artisan commands that run hourly via the scheduler and cache their result — so this page never triggers expensive work on your visit, it just reads what already ran.</p>
            </section>
        </main>
    </div>
</body>
</html>
