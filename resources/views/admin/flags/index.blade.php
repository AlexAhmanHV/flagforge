@extends('layouts.admin')

@section('content')
    <h2>Flags: {{ $project->name }}</h2>
    <p><a href="{{ route('admin.projects.show', $project) }}">Back to project</a></p>

    @can('edit-project', $project)
        <form method="POST" action="{{ route('admin.flags.store', $project) }}">
            @csrf
            <label>Key <input type="text" name="key" required></label>
            <label>Description <input type="text" name="description"></label>
            <input type="hidden" name="type" value="BOOLEAN">
            <label><input type="hidden" name="is_critical" value="0"><input type="checkbox" name="is_critical" value="1"> Critical flag</label>
            <button type="submit">Create Flag</button>
        </form>
    @endcan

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
        @foreach($flags as $flag)
            <tr>
                <td><a href="{{ route('admin.flags.show', [$project, $flag]) }}">{{ $flag->key }}</a></td>
                <td>{{ $flag->type }}</td>
                <td>{{ $flag->is_critical ? 'yes' : 'no' }}</td>
                <td>{{ $flag->archived_at ? 'yes' : 'no' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
