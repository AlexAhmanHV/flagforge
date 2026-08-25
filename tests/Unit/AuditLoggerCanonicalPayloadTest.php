<?php

namespace Tests\Unit;

use App\Services\AuditLogger;
use PHPUnit\Framework\TestCase;

class AuditLoggerCanonicalPayloadTest extends TestCase
{
    public function test_key_order_does_not_affect_the_encoded_payload(): void
    {
        $writtenOrder = [
            'after' => ['published_version' => 1, 'draft_version' => 1],
            'action' => 'ENVIRONMENT_PUBLISHED',
        ];

        // Simulates Postgres jsonb canonicalizing key order on read-back.
        $readBackOrder = [
            'action' => 'ENVIRONMENT_PUBLISHED',
            'after' => ['draft_version' => 1, 'published_version' => 1],
        ];

        $this->assertSame(
            AuditLogger::canonicalPayload($writtenOrder),
            AuditLogger::canonicalPayload($readBackOrder)
        );
    }

    public function test_differing_values_still_produce_different_payloads(): void
    {
        $this->assertNotSame(
            AuditLogger::canonicalPayload(['action' => 'A']),
            AuditLogger::canonicalPayload(['action' => 'B'])
        );
    }
}
