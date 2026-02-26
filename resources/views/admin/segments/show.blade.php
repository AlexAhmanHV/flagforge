@extends('layouts.admin')

@section('content')
    <h2>Segment: {{ $segment->name }}</h2>
    <p><a href="{{ route('admin.segments.index', $project) }}">Back to segments</a></p>

    @can('edit-project', $project)
        <form method="POST" action="{{ route('admin.segments.members.store', [$project, $segment]) }}">
            @csrf
            <label>User key <input type="text" name="user_key" required></label>
            <button type="submit">Add member</button>
        </form>
    @endcan

    <table>
        <thead><tr><th>User key</th><th>Created</th><th></th></tr></thead>
        <tbody>
        @foreach($segment->members as $member)
            <tr>
                <td>{{ $member->user_key }}</td>
                <td>{{ $member->created_at }}</td>
                <td>
                    @can('edit-project', $project)
                        <form method="POST" action="{{ route('admin.segments.members.destroy', [$project, $segment, $member]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Remove</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
