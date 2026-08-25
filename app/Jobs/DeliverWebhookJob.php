<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(
        public int $webhookEndpointId,
        public string $event,
        public array $payload
    ) {}

    public function handle(): void
    {
        $endpoint = WebhookEndpoint::query()->find($this->webhookEndpointId);
        if (! $endpoint || ! $endpoint->enabled) {
            return;
        }

        $body = json_encode($this->payload, JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', $body, $endpoint->secret);

        $delivery = [
            'webhook_endpoint_id' => $endpoint->id,
            'event' => $this->event,
            'payload' => $this->payload,
        ];

        try {
            $response = Http::withBody($body, 'application/json')
                ->withHeaders([
                    'X-FlagForge-Event' => $this->event,
                    'X-FlagForge-Signature' => 'sha256='.$signature,
                ])
                ->timeout(10)
                ->post($endpoint->url);

            $delivery['response_status'] = $response->status();
        } catch (\Throwable $e) {
            $delivery['error'] = $e->getMessage();
        }

        WebhookDelivery::query()->create($delivery);
    }
}
