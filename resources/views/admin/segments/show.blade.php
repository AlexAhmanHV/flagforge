@extends('layouts.admin')

@section('content')
    <h2>Segment: {{ $segment->name }}</h2>
    <a class="back-link" href="{{ route('admin.segments.index', $project) }}">Back to segments</a>

    @can('edit-project', $project)
        <div class="card section-card">
            <h3>Add member</h3>
            <form method="POST" action="{{ route('admin.segments.members.store', [$project, $segment]) }}">
                @csrf
                <label>User key <input type="text" name="user_key" required></label>
                <button type="submit">Add member</button>
            </form>
        </div>
    @endcan

    <div class="card section-card">
        <h3>Members</h3>
        <table>
            <thead><tr><th>User key</th><th>Created</th><th></th></tr></thead>
            <tbody>
            @forelse($segment->members as $member)
                <tr>
                    <td>{{ $member->user_key }}</td>
                    <td>{{ $member->created_at?->diffForHumans() }}</td>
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
            @empty
                <tr><td colspan="3" class="muted">No members yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
