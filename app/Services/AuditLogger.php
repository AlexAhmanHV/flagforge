<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    public function log(
        string $action,
        string $entityType,
        string $entityId,
        ?array $before = null,
        ?array $after = null,
        ?User $actor = null
    ): void {
        $record = DB::transaction(function () use ($action, $entityType, $entityId, $before, $after, $actor): AuditLog {
            $previousChecksum = AuditLog::query()->latest('id')->value('checksum');
            $createdAt = now();
            $payload = self::canonicalPayload([
                'actor_user_id' => $actor?->id,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'before' => $before,
                'after' => $after,
                'created_at' => $createdAt->toIso8601String(),
            ]);
            $checksum = hash('sha256', ($previousChecksum ?: 'GENESIS').'|'.$payload);

            return AuditLog::query()->create([
                'actor_user_id' => $actor?->id,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'before' => $before,
                'after' => $after,
                'previous_checksum' => $previousChecksum,
                'checksum' => $checksum,
                'created_at' => $createdAt,
            ]);
        });

        if ((bool) config('flagforge.audit.siem_enabled', false)) {
            Log::channel('siem')->info('flagforge.audit', [
                'audit_log_id' => $record->id,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'actor_user_id' => $actor?->id,
                'occurred_at' => $record->created_at?->toIso8601String(),
                'before' => $before,
                'after' => $after,
            ]);
        }
    }

    /**
     * JSON-encode a payload with keys sorted recursively at every level.
     *
     * Postgres jsonb columns silently reorder object keys on storage, so
     * hashing json_encode() of a freshly-built array (key order as written)
     * never matches hashing the same data read back from a jsonb column
     * (key order canonicalized by Postgres). Sorting keys before encoding,
     * both here and in flagforge:audit:verify-chain, makes the checksum
     * independent of storage-driven key reordering.
     */
    public static function canonicalPayload(array $data): string
    {
        $sort = static function (&$value) use (&$sort): void {
            if (is_array($value)) {
                foreach ($value as &$item) {
                    $sort($item);
                }
                unset($item);
                ksort($value);
            }
        };
        $sort($data);

        return json_encode($data, JSON_UNESCAPED_SLASHES);
    }
}
