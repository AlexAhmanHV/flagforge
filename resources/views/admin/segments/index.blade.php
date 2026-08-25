@extends('layouts.admin')

@section('content')
    <h2>Segments: {{ $project->name }}</h2>
    <a class="back-link" href="{{ route('admin.projects.show', $project) }}">Back to project</a>

    @can('edit-project', $project)
        <div class="card section-card">
            <h3>New segment</h3>
            <form method="POST" action="{{ route('admin.segments.store', $project) }}">
                @csrf
                <label>Name <input type="text" name="name" required></label>
                <button type="submit">Create Segment</button>
            </form>
        </div>
    @endcan

    <div class="card section-card">
        <h3>All segments</h3>
        <table>
            <thead><tr><th>Name</th><th>Members</th></tr></thead>
            <tbody>
            @forelse($segments as $segment)
                <tr>
                    <td><a href="{{ route('admin.segments.show', [$project, $segment]) }}">{{ $segment->name }}</a></td>
                    <td>{{ $segment->members_count }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="muted">No segments yet. Create your first one above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
