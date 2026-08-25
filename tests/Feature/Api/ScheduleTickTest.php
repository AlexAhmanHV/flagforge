<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ScheduleTickTest extends TestCase
{
    public function test_it_runs_the_schedule_without_a_configured_secret(): void
    {
        Config::set('flagforge.cron_secret', null);

        $response = $this->postJson('/api/internal/schedule-tick');

        $response->assertOk()->assertJson(['ok' => true]);
    }

    public function test_it_rejects_a_missing_or_wrong_bearer_token(): void
    {
        Config::set('flagforge.cron_secret', 'expected-secret');

        $this->postJson('/api/internal/schedule-tick')->assertUnauthorized();

        $this->postJson('/api/internal/schedule-tick', [], [
            'Authorization' => 'Bearer wrong-secret',
        ])->assertUnauthorized();
    }

    public function test_it_accepts_the_correct_bearer_token(): void
    {
        Config::set('flagforge.cron_secret', 'expected-secret');

        $response = $this->postJson('/api/internal/schedule-tick', [], [
            'Authorization' => 'Bearer expected-secret',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
    }
}
