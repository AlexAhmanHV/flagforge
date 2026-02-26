@extends('layouts.admin')

@section('content')
    <h2>Diff: {{ $project->name }} / {{ $environment->key }}</h2>
    <p><a href="{{ route('admin.projects.show', $project) }}">Back to project</a></p>
    <p class="muted">Review draft vs published delta before approving production changes.</p>
    <p class="muted">
        Total changes: {{ $diff['summary']['total_changes'] }}
        (rules: {{ $diff['summary']['rules'] }}, targets: {{ $diff['summary']['targets'] }}, segment rules: {{ $diff['summary']['segment_rules'] }})
    </p>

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
            <tr><td colspan="3">No rule changes</td></tr>
        @endforelse
        </tbody>
    </table>
    <pre>{{ json_encode($diff['rules'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>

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
            <tr><td colspan="3">No target changes</td></tr>
        @endforelse
        </tbody>
    </table>
    <pre>{{ json_encode($diff['targets'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>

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
            <tr><td colspan="3">No segment rule changes</td></tr>
        @endforelse
        </tbody>
    </table>
    <pre>{{ json_encode($diff['segment_rules'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
@endsection
