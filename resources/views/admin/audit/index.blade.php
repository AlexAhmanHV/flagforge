@extends('layouts.admin')

@section('content')
    <h2>Audit Log</h2>
    <p class="muted">Trace all high-impact changes in one timeline.</p>

    <form method="GET" action="{{ route('admin.audit.index') }}">
        <label>Action <input type="text" name="action" value="{{ $filters['action'] ?? '' }}"></label>
        <label>Entity <input type="text" name="entity_type" value="{{ $filters['entity_type'] ?? '' }}"></label>
        <label>Actor email <input type="text" name="actor_email" value="{{ $filters['actor_email'] ?? '' }}"></label>
        <label>From <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label>To <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
        <button type="submit">Filter</button>
        <a href="{{ route('admin.audit.export', array_merge($filters, ['format' => 'jsonl'])) }}">Export JSONL</a>
        <a href="{{ route('admin.audit.export', array_merge($filters, ['format' => 'csv'])) }}">Export CSV</a>
    </form>

    <table>
        <thead><tr><th>Time</th><th>Action</th><th>Entity</th><th>Actor</th><th>Checksum</th><th>Details</th></tr></thead>
        <tbody>
        @foreach($logs as $log)
            <tr>
                <td>{{ $log->created_at }}</td>
                <td>{{ $log->action }}</td>
                <td>{{ $log->entity_type }}#{{ $log->entity_id }}</td>
                <td>{{ $log->actor?->email ?? 'system' }}</td>
                <td><code>{{ $log->checksum ? substr($log->checksum, 0, 10).'...' : '-' }}</code></td>
                <td>
                    <details>
                        <summary>Before/After</summary>
                        <strong>Chain</strong>
                        <pre>{{ json_encode(['previous_checksum' => $log->previous_checksum, 'checksum' => $log->checksum], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        <strong>Before</strong>
                        <pre>{{ json_encode($log->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        <strong>After</strong>
                        <pre>{{ json_encode($log->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </details>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    {{ $logs->links() }}
@endsection
