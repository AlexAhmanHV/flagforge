@extends('layouts.admin')

@section('content')
    <h2>Diff: {{ $project->name }} / {{ $environment->key }}</h2>
    <a class="back-link" href="{{ route('admin.projects.show', $project) }}">Back to project</a>
    <p class="muted page-intro">Review draft vs published delta before approving production changes.</p>

    <div class="status-grid">
        <div class="status-tile">
            <span class="status-tile-label">Total changes</span>
            <span class="status-tile-value">{{ $diff['summary']['total_changes'] }}</span>
        </div>
        <div class="status-tile">
            <span class="status-tile-label">Rules</span>
            <span class="status-tile-value">{{ $diff['summary']['rules'] }}</span>
        </div>
        <div class="status-tile">
            <span class="status-tile-label">Targets</span>
            <span class="status-tile-value">{{ $diff['summary']['targets'] }}</span>
        </div>
        <div class="status-tile">
            <span class="status-tile-label">Segment rules</span>
            <span class="status-tile-value">{{ $diff['summary']['segment_rules'] }}</span>
        </div>
    </div>

    <div class="card section-card">
        <h3>Rules Diff</h3>
        <table>
            <thead><tr><th>Flag</th><th>Type</th><th>Changed by</th></tr></thead>
            <tbody>
            @forelse($diff['rules'] as $change)
                <tr>
                    <td>{{ $change['flag_key'] ?? '#'.$change['flag_id'] }}</td>
                    <td>{{ $change['type'] }}</td>
                    <td>{{ $change['changed_by'] ?? 'unknown' }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No rule changes</td></tr>
            @endforelse
            </tbody>
        </table>
        @if(!empty($diff['rules']))
            <details>
                <summary>Raw diff</summary>
                <pre>{{ json_encode($diff['rules'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
        @endif
    </div>

    <div class="card section-card">
        <h3>Targets Diff</h3>
        <table>
            <thead><tr><th>Flag</th><th>Key</th><th>Type</th></tr></thead>
            <tbody>
            @forelse($diff['targets'] as $change)
                <tr>
                    <td>{{ $change['flag_key'] ?? '-' }}</td>
                    <td><code>{{ $change['key'] }}</code></td>
                    <td>{{ $change['type'] }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No target changes</td></tr>
            @endforelse
            </tbody>
        </table>
        @if(!empty($diff['targets']))
            <details>
                <summary>Raw diff</summary>
                <pre>{{ json_encode($diff['targets'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
        @endif
    </div>

    <div class="card section-card">
        <h3>Segment Rules Diff</h3>
        <table>
            <thead><tr><th>Flag</th><th>Segment</th><th>Type</th></tr></thead>
            <tbody>
            @forelse($diff['segment_rules'] as $change)
                <tr>
                    <td>{{ $change['flag_key'] ?? '-' }}</td>
                    <td>{{ $change['segment'] ?? '-' }}</td>
                    <td>{{ $change['type'] }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No segment rule changes</td></tr>
            @endforelse
            </tbody>
        </table>
        @if(!empty($diff['segment_rules']))
            <details>
                <summary>Raw diff</summary>
                <pre>{{ json_encode($diff['segment_rules'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            </details>
        @endif
    </div>
@endsection
