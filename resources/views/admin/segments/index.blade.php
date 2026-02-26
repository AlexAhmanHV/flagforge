@extends('layouts.admin')

@section('content')
    <h2>Segments: {{ $project->name }}</h2>
    <p><a href="{{ route('admin.projects.show', $project) }}">Back to project</a></p>

    @can('edit-project', $project)
        <form method="POST" action="{{ route('admin.segments.store', $project) }}">
            @csrf
            <label>Name <input type="text" name="name" required></label>
            <button type="submit">Create Segment</button>
        </form>
    @endcan

    <table>
        <thead><tr><th>Name</th><th>Members</th></tr></thead>
        <tbody>
        @foreach($segments as $segment)
            <tr>
                <td><a href="{{ route('admin.segments.show', [$project, $segment]) }}">{{ $segment->name }}</a></td>
                <td>{{ $segment->members_count }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
