@extends('layouts.admin')

@section('content')
    <h2>Flags: {{ $project->name }}</h2>
    <a class="back-link" href="{{ route('admin.projects.show', $project) }}">Back to project</a>

    @can('edit-project', $project)
        <div class="card section-card">
            <h3>New flag</h3>
            <form method="POST" action="{{ route('admin.flags.store', $project) }}">
                @csrf
                <label>Key <input type="text" name="key" required></label>
                <label>Description <input type="text" name="description"></label>
                <label>Type
                    <select name="type">
                        <option value="BOOLEAN">Boolean (on/off)</option>
                        <option value="STRING">String (multivariate)</option>
                    </select>
                </label>
                <label class="checkline"><input type="hidden" name="is_critical" value="0"><input type="checkbox" name="is_critical" value="1"> Critical flag</label>
                <button type="submit">Create Flag</button>
            </form>
        </div>
    @endcan

    <div class="card section-card">
        <h3>All flags</h3>
        <table>
            <thead>
            <tr>
                <th>Key</th>
                <th>Type</th>
                <th>Critical</th>
                <th>Archived</th>
            </tr>
            </thead>
            <tbody>
            @forelse($flags as $flag)
                <tr>
                    <td><a href="{{ route('admin.flags.show', [$project, $flag]) }}">{{ $flag->key }}</a></td>
                    <td>{{ $flag->type }}</td>
                    <td>
                        @if($flag->is_critical)
                            <span class="badge badge-critical">CRITICAL</span>
                        @else
                            <span class="badge badge-off">standard</span>
                        @endif
                    </td>
                    <td><span class="badge {{ $flag->archived_at ? 'badge-off' : 'badge-on' }}">{{ $flag->archived_at ? 'archived' : 'active' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No flags yet. Create your first one above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
