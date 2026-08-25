@extends('layouts.admin')

@section('content')
    <h2>Observability</h2>
    <p class="muted page-intro">Operational pulse for evaluation engine and config cache behavior.</p>

    <div class="card section-card">
        <h3>Evaluate performance</h3>
        <div class="status-grid">
            <div class="status-tile">
                <span class="status-tile-label">Evaluate calls</span>
                <span class="status-tile-value">{{ $metrics['evaluate_calls'] }}</span>
            </div>
            <div class="status-tile">
                <span class="status-tile-label">Flags evaluated</span>
                <span class="status-tile-value">{{ $metrics['evaluate_flags'] }}</span>
            </div>
            <div class="status-tile">
                <span class="status-tile-label">Last eval latency</span>
                <span class="status-tile-value">{{ $metrics['last_eval_ms'] !== null ? $metrics['last_eval_ms'].' ms' : 'n/a' }}</span>
            </div>
            <div class="status-tile">
                <span class="status-tile-label">Avg latency ({{ $metrics['latency_samples'] }} samples)</span>
                <span class="status-tile-value">{{ $metrics['latency_avg_ms'] !== null ? $metrics['latency_avg_ms'].' ms' : 'n/a' }}</span>
            </div>
            <div class="status-tile">
                <span class="status-tile-label">p95 latency (SLO {{ $metrics['evaluate_p95_slo_ms'] }} ms)</span>
                <span class="status-tile-value">{{ $metrics['latency_p95_ms'] !== null ? $metrics['latency_p95_ms'].' ms' : 'n/a' }}</span>
            </div>
            <div class="status-tile">
                <span class="status-tile-label">SLO status</span>
                <span class="badge badge-{{ strtolower($metrics['evaluate_slo_status']) }}">{{ $metrics['evaluate_slo_status'] }}</span>
            </div>
        </div>
    </div>

    <div class="card section-card">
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
        </div>
    </div>

    <div class="card section-card">
        <h3>Queue health</h3>
        <div class="status-grid">
            <div class="status-tile">
                <span class="status-tile-label">Queue backlog</span>
                <span class="status-tile-value">{{ $queueBacklog ?? 'n/a' }}</span>
            </div>
            <div class="status-tile">
                <span class="status-tile-label">Failed jobs</span>
                <span class="status-tile-value">{{ $failedJobs ?? 'n/a' }}</span>
            </div>
        </div>
    </div>
@endsection
