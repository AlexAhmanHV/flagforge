<?php

namespace FlagForge\SDK;

class FlagForgeClient
{
    private string $baseUrl;

    private string $apiKey;

    private string $environment;

    private int $pollIntervalSeconds;

    private array $cache = [];

    public function __construct(string $baseUrl, string $apiKey, string $environment = 'prod', int $pollIntervalSeconds = 30)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiKey = $apiKey;
        $this->environment = $environment;
        $this->pollIntervalSeconds = $pollIntervalSeconds;
    }

    public function evaluate(string $userKey, array $flags, array $context = []): array
    {
        $payload = [
            'environment' => $this->environment,
            'user' => [
                'key' => $userKey,
                'context' => $context,
            ],
            'flags' => array_values($flags),
        ];

        $response = $this->request('POST', '/api/v1/evaluate', $payload);

        return $response['results'] ?? [];
    }

    public function getFlagsWithPolling(string $userKey, array $context = []): array
    {
        $cacheKey = $this->cacheKey($userKey, $context);
        $cached = $this->cache[$cacheKey] ?? null;
        $now = time();

        if ($cached && $cached['expires_at'] > $now) {
            return $cached['results'];
        }

        $query = http_build_query([
            'environment' => $this->environment,
            'user_key' => $userKey,
            'context' => $context,
        ]);

        $response = $this->request('GET', '/api/v1/config?'.$query);
        $results = $response['results'] ?? [];
        $this->cache[$cacheKey] = [
            'results' => $results,
            'meta' => $response['meta'] ?? [],
            'expires_at' => $now + $this->pollIntervalSeconds,
        ];

        return $results;
    }

    private function cacheKey(string $userKey, array $context): string
    {
        return hash('sha256', $userKey.'|'.json_encode($context));
    }

    private function request(string $method, string $path, ?array $payload = null): array
    {
        $headers = [
            'Content-Type: application/json',
            'X-API-Key: '.$this->apiKey,
        ];

        $options = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'ignore_errors' => true,
            ],
        ];

        if ($payload !== null && $method !== 'GET') {
            $options['http']['content'] = json_encode($payload);
        }

        $raw = file_get_contents($this->baseUrl.$path, false, stream_context_create($options));
        if ($raw === false) {
            throw new \RuntimeException('FlagForge request failed.');
        }

        $json = json_decode($raw, true);
        if (! is_array($json)) {
            throw new \RuntimeException('Invalid JSON from FlagForge.');
        }

        return $json;
    }
}
