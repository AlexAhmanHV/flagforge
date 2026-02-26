<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class EvaluationTelemetryService
{
    public function cacheHit(): void
    {
        Cache::increment('ff:metrics:cache_hits');
    }

    public function cacheMiss(): void
    {
        Cache::increment('ff:metrics:cache_misses');
    }

    public function recordEvaluation(float $durationMs, int $flagCount, string $environment, string $project): void
    {
        Cache::increment('ff:metrics:evaluate_calls');
        Cache::increment('ff:metrics:evaluate_flags', $flagCount);
        Cache::put('ff:metrics:last_eval_ms', round($durationMs, 2), now()->addDays(7));
        $samples = (array) Cache::get('ff:metrics:latency_samples', []);
        $samples[] = round($durationMs, 2);
        if (count($samples) > 500) {
            $samples = array_slice($samples, -500);
        }
        Cache::put('ff:metrics:latency_samples', $samples, now()->addDays(7));

        Log::info('flagforge.evaluate', [
            'duration_ms' => round($durationMs, 2),
            'flag_count' => $flagCount,
            'environment' => $environment,
            'project' => $project,
        ]);
    }

    public function snapshot(): array
    {
        $hits = (int) Cache::get('ff:metrics:cache_hits', 0);
        $misses = (int) Cache::get('ff:metrics:cache_misses', 0);
        $total = $hits + $misses;

        $samples = (array) Cache::get('ff:metrics:latency_samples', []);
        sort($samples);
        $sampleCount = count($samples);
        $p95 = null;
        $avg = null;
        if ($sampleCount > 0) {
            $p95 = $samples[(int) floor(($sampleCount - 1) * 0.95)];
            $avg = round(array_sum($samples) / $sampleCount, 2);
        }
        $sloTargetMs = (float) config('flagforge.performance.evaluate_p95_slo_ms', 50);

        return [
            'evaluate_calls' => (int) Cache::get('ff:metrics:evaluate_calls', 0),
            'evaluate_flags' => (int) Cache::get('ff:metrics:evaluate_flags', 0),
            'cache_hits' => $hits,
            'cache_misses' => $misses,
            'cache_hit_rate' => $total > 0 ? round(($hits / $total) * 100, 2) : null,
            'last_eval_ms' => Cache::get('ff:metrics:last_eval_ms'),
            'latency_avg_ms' => $avg,
            'latency_p95_ms' => $p95,
            'latency_samples' => $sampleCount,
            'evaluate_p95_slo_ms' => $sloTargetMs,
            'evaluate_slo_status' => $p95 === null ? 'n/a' : ($p95 <= $sloTargetMs ? 'PASS' : 'FAIL'),
        ];
    }
}
