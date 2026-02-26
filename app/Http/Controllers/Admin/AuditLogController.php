<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('view-admin');

        $query = $this->buildQuery($request);

        return view('admin.audit.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'filters' => $request->only(['action', 'entity_type', 'actor_email', 'from', 'to']),
        ]);
    }

    public function export(Request $request)
    {
        $this->authorize('view-admin');

        $format = strtolower((string) $request->query('format', 'jsonl'));
        abort_unless(in_array($format, ['jsonl', 'csv'], true), 400, 'Unsupported export format');

        $query = $this->buildQuery($request)->orderBy('id');

        $filename = 'audit-log-'.$format.'-'.now()->format('Ymd-His').'.'.$format;
        $headers = [
            'Content-Type' => $format === 'csv' ? 'text/csv' : 'application/x-ndjson',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        return response()->streamDownload(function () use ($query, $format): void {
            if ($format === 'csv') {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['id', 'created_at', 'action', 'entity_type', 'entity_id', 'actor_email', 'previous_checksum', 'checksum', 'before_json', 'after_json']);
                $query->chunkById(500, function ($logs) use ($out): void {
                    foreach ($logs as $log) {
                        fputcsv($out, [
                            $log->id,
                            optional($log->created_at)->toDateTimeString(),
                            $log->action,
                            $log->entity_type,
                            $log->entity_id,
                            $log->actor?->email,
                            $log->previous_checksum,
                            $log->checksum,
                            json_encode($log->before),
                            json_encode($log->after),
                        ]);
                    }
                });
                fclose($out);

                return;
            }

            $query->chunkById(500, function ($logs): void {
                foreach ($logs as $log) {
                    echo json_encode([
                        'id' => $log->id,
                        'created_at' => optional($log->created_at)->toIso8601String(),
                        'action' => $log->action,
                        'entity_type' => $log->entity_type,
                        'entity_id' => $log->entity_id,
                        'actor_email' => $log->actor?->email,
                        'previous_checksum' => $log->previous_checksum,
                        'checksum' => $log->checksum,
                        'before' => $log->before,
                        'after' => $log->after,
                    ], JSON_UNESCAPED_SLASHES).PHP_EOL;
                }
            });
        }, $filename, $headers);
    }

    private function buildQuery(Request $request)
    {
        $query = AuditLog::query()->with('actor')->latest('created_at');

        if ($request->filled('action')) {
            $query->where('action', 'like', '%'.$request->string('action').'%');
        }
        if ($request->filled('entity_type')) {
            $query->where('entity_type', 'like', '%'.$request->string('entity_type').'%');
        }
        if ($request->filled('actor_email')) {
            $email = (string) $request->string('actor_email');
            $query->whereHas('actor', fn ($actor) => $actor->where('email', 'like', '%'.$email.'%'));
        }
        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->string('from')->toString().' 00:00:00');
        }
        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->string('to')->toString().' 23:59:59');
        }

        return $query;
    }
}
