<?php

namespace App\Services;

use App\Models\Environment;
use App\Models\EnvironmentPublishRequest;
use App\Models\EnvironmentReleaseEvent;
use App\Models\EnvironmentReleaseSnapshot;
use App\Models\User;

class EnvironmentReleaseEventLogger
{
    public function __construct(private WebhookDispatcher $webhookDispatcher) {}

    public function log(
        Environment $environment,
        string $eventType,
        ?User $actor = null,
        ?EnvironmentPublishRequest $publishRequest = null,
        ?EnvironmentReleaseSnapshot $snapshot = null,
        ?array $metadata = null
    ): void {
        EnvironmentReleaseEvent::query()->create([
            'project_id' => $environment->project_id,
            'environment_id' => $environment->id,
            'publish_request_id' => $publishRequest?->id,
            'snapshot_id' => $snapshot?->id,
            'actor_user_id' => $actor?->id,
            'event_type' => $eventType,
            'metadata' => $metadata,
        ]);

        $this->webhookDispatcher->dispatchForReleaseEvent($environment, $eventType, $metadata);
    }
}
