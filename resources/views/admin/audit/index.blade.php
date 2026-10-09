@extends('layouts.admin')

@section('content')
    <x-page-header title="Audit Log" description="Trace all high-impact changes in one timeline." :breadcrumbs="['Projects' => route('admin.projects.index'), 'Audit Log' => null]">
        <x-slot:actions>
            <a class="btn btn-ghost" href="{{ route('admin.audit.export', array_merge($filters, ['format' => 'jsonl'])) }}">Export JSONL</a>
            <a class="btn btn-ghost" href="{{ route('admin.audit.export', array_merge($filters, ['format' => 'csv'])) }}">Export CSV</a>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Filter">
        <form class="audit-filter" method="GET" action="{{ route('admin.audit.index') }}">
            <div class="form-row">
                <div class="field">
                    <label class="field-label" for="audit-action">Action</label>
                    <input id="audit-action" type="text" name="action" value="{{ $filters['action'] ?? '' }}">
                </div>
                <div class="field">
                    <label class="field-label" for="audit-entity">Entity</label>
                    <input id="audit-entity" type="text" name="entity_type" value="{{ $filters['entity_type'] ?? '' }}">
                </div>
                <div class="field">
                    <label class="field-label" for="audit-actor">Actor email</label>
                    <input id="audit-actor" type="text" name="actor_email" value="{{ $filters['actor_email'] ?? '' }}">
                </div>
                <div class="field">
                    <label class="field-label" for="audit-from">From</label>
                    <input id="audit-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div class="field">
                    <label class="field-label" for="audit-to">To</label>
                    <input id="audit-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
        </form>
    </x-card>

    <x-card title="Entries" flush>
        <div class="table-wrap">
            <table class="table audit-table">
                <thead><tr><th>Time</th><th>Action</th><th>Entity</th><th>Actor</th><th>Checksum</th><th>Details</th></tr></thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td><span class="nowrap" title="{{ $log->created_at }}">{{ $log->created_at?->diffForHumans() }}</span></td>
                        <td><x-badge variant="neutral" class="mono">{{ $log->action }}</x-badge></td>
                        <td class="mono">{{ $log->entity_type }}#{{ $log->entity_id }}</td>
                        <td>{{ $log->actor?->email ?? 'system' }}</td>
                        <td><code class="mono subtle" title="{{ $log->checksum }}">{{ $log->checksum ? substr($log->checksum, 0, 10).'...' : '-' }}</code></td>
                        <td class="audit-details">
                            <details class="code-block">
                                <summary>Before/After</summary>
                                <div class="audit-body">
                                    <div>
                                        <span class="section-label">Chain</span>
                                        <pre>{{ json_encode(['previous_checksum' => $log->previous_checksum, 'checksum' => $log->checksum], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </div>
                                    <div class="audit-diff">
                                        <div>
                                            <span class="section-label">Before</span>
                                            <pre>{{ json_encode($log->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </div>
                                        <div>
                                            <span class="section-label">After</span>
                                            <pre>{{ json_encode($log->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </div>
                                    </div>
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state text="No audit entries match this filter." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{ $logs->links() }}
@endsection
