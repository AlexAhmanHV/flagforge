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
            $payload = json_encode([
                'actor_user_id' => $actor?->id,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'before' => $before,
                'after' => $after,
                'created_at' => $createdAt->toIso8601String(),
            ], JSON_UNESCAPED_SLASHES);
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
}
