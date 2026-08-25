<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    public function test_status_page_is_public_with_no_cached_data(): void
    {
        $this->get('/status')
            ->assertOk()
            ->assertSee('no run yet')
            ->assertSee('not verified yet');
    }

    public function test_status_page_shows_cached_benchmark_and_audit_chain_results(): void
    {
        Cache::put('ff:status:benchmark', [
            'iterations' => 300,
            'flags_per_eval' => 3,
            'avg_ms' => 5.1,
            'p95_ms' => 12.4,
            'max_ms' => 20.0,
            'slo_target_ms' => 50.0,
            'slo_status' => 'PASS',
            'ran_at' => now()->toIso8601String(),
        ]);

        Cache::put('ff:status:audit_chain', [
            'processed' => 42,
            'invalid' => 0,
            'status' => 'VERIFIED',
            'ran_at' => now()->toIso8601String(),
        ]);

        $this->get('/status')
            ->assertOk()
            ->assertSee('PASS')
            ->assertSee('VERIFIED');
    }
}
