<?php

return [
    'approval' => [
        'prod_required_approvals' => (int) env('FLAGFORGE_PROD_REQUIRED_APPROVALS', 2),
        'webhook_url' => env('FLAGFORGE_APPROVAL_WEBHOOK_URL'),
    ],
    'audit' => [
        'retention_days' => (int) env('FLAGFORGE_AUDIT_RETENTION_DAYS', 180),
        'siem_enabled' => (bool) env('FLAGFORGE_AUDIT_SIEM_ENABLED', false),
    ],
    'performance' => [
        'evaluate_p95_slo_ms' => (float) env('FLAGFORGE_EVAL_P95_SLO_MS', 50),
        'warm_on_miss' => (bool) env('FLAGFORGE_WARM_ON_CACHE_MISS', true),
    ],
];
