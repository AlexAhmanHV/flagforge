@extends('layouts.admin')

@section('content')
    <x-page-header title="Observability" description="Operational pulse for evaluation engine and config cache behavior." />

    <x-card title="Evaluate performance">
        <div class="stat-grid">
            <div class="stat">
                <span class="stat-label">Evaluate calls</span>
                <span class="stat-value">{{ $metrics['evaluate_calls'] }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">Flags evaluated</span>
                <span class="stat-value">{{ $metrics['evaluate_flags'] }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">Last eval latency</span>
                <span class="stat-value">{{ $metrics['last_eval_ms'] !== null ? $metrics['last_eval_ms'].' ms' : 'n/a' }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">Avg latency ({{ $metrics['latency_samples'] }} samples)</span>
                <span class="stat-value">{{ $metrics['latency_avg_ms'] !== null ? $metrics['latency_avg_ms'].' ms' : 'n/a' }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">p95 latency (SLO {{ $metrics['evaluate_p95_slo_ms'] }} ms)</span>
                <span class="stat-value">{{ $metrics['latency_p95_ms'] !== null ? $metrics['latency_p95_ms'].' ms' : 'n/a' }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">SLO status</span>
                <span class="stat-value"><x-badge :variant="match(strtoupper($metrics['evaluate_slo_status'])) { 'PASS' => 'on', 'FAIL' => 'critical', default => 'neutral' }">{{ $metrics['evaluate_slo_status'] }}</x-badge></span>
            </div>
        </div>
    </x-card>

    <x-card title="Cache efficiency">
        <div class="stat-grid">
            <div class="stat">
                <span class="stat-label">Hit rate</span>
                <span class="stat-value">{{ $metrics['cache_hit_rate'] !== null ? $metrics['cache_hit_rate'].'%' : 'n/a' }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">Hits / misses</span>
                <span class="stat-value">{{ $metrics['cache_hits'] }} / {{ $metrics['cache_misses'] }}</span>
            </div>
        </div>
    </x-card>

    <x-card title="Queue health">
        <div class="stat-grid">
            <div class="stat">
                <span class="stat-label">Queue backlog</span>
                <span class="stat-value">{{ $queueBacklog ?? 'n/a' }}</span>
            </div>
            <div class="stat">
                <span class="stat-label">Failed jobs</span>
                <span class="stat-value">{{ $failedJobs ?? 'n/a' }}</span>
            </div>
        </div>
    </x-card>
@endsection
