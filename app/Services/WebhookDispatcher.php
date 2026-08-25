<?php

namespace App\Services;

use App\Jobs\DeliverWebhookJob;
use App\Models\Environment;
use Illuminate\Support\Carbon;

class WebhookDispatcher
{
    // Only release-lifecycle events that actually change published config are
    // worth notifying external systems about; approval-workflow steps
    // (requested, approved-step, rejected) are internal governance noise.
    private const EVENT_MAP = [
        'ENVIRONMENT_PUBLISHED_DIRECT' => 'environment.published',
        'PUBLISH_APPROVED_FINAL' => 'environment.published',
        'PUBLISH_EXECUTED_SCHEDULED' => 'environment.published',
        'ENVIRONMENT_ROLLBACK' => 'environment.rolled_back',
    ];

    public function dispatchForReleaseEvent(Environment $environment, string $releaseEventType, ?array $metadata): void
    {
        $webhookEvent = self::EVENT_MAP[$releaseEventType] ?? null;
        if (! $webhookEvent) {
            return;
        }

        $endpoints = $environment->project->webhookEndpoints()->enabled()->get();
        if ($endpoints->isEmpty()) {
            return;
        }

        $payload = [
            'event' => $webhookEvent,
            'project' => $environment->project->name,
            'environment' => $environment->key,
            'version' => $metadata['published_version'] ?? $metadata['new_published_version'] ?? null,
            'occurred_at' => Carbon::now()->toIso8601String(),
        ];

        foreach ($endpoints as $endpoint) {
            DeliverWebhookJob::dispatch($endpoint->id, $webhookEvent, $payload);
        }
    }
}
