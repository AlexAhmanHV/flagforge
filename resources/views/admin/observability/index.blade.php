@extends('layouts.admin')

@section('content')
    <h2>Observability</h2>
    <p class="muted">Operational pulse for evaluation engine and config cache behavior.</p>
    <table>
        <thead><tr><th>Metric</th><th>Value</th></tr></thead>
        <tbody>
            <tr><td>Evaluate calls</td><td>{{ $metrics['evaluate_calls'] }}</td></tr>
            <tr><td>Evaluated flags total</td><td>{{ $metrics['evaluate_flags'] }}</td></tr>
            <tr><td>Cache hits</td><td>{{ $metrics['cache_hits'] }}</td></tr>
            <tr><td>Cache misses</td><td>{{ $metrics['cache_misses'] }}</td></tr>
            <tr><td>Cache hit rate</td><td>{{ $metrics['cache_hit_rate'] !== null ? $metrics['cache_hit_rate'].'%' : 'n/a' }}</td></tr>
            <tr><td>Last eval latency (ms)</td><td>{{ $metrics['last_eval_ms'] ?? 'n/a' }}</td></tr>
            <tr><td>Eval latency avg (ms)</td><td>{{ $metrics['latency_avg_ms'] ?? 'n/a' }}</td></tr>
            <tr><td>Eval latency p95 (ms)</td><td>{{ $metrics['latency_p95_ms'] ?? 'n/a' }}</td></tr>
            <tr><td>Eval sample size</td><td>{{ $metrics['latency_samples'] }}</td></tr>
            <tr><td>Eval p95 SLO target (ms)</td><td>{{ $metrics['evaluate_p95_slo_ms'] }}</td></tr>
            <tr><td>Eval SLO status</td><td>{{ $metrics['evaluate_slo_status'] }}</td></tr>
            <tr><td>Queue backlog</td><td>{{ $queueBacklog ?? 'n/a' }}</td></tr>
            <tr><td>Failed jobs</td><td>{{ $failedJobs ?? 'n/a' }}</td></tr>
        </tbody>
    </table>
@endsection
