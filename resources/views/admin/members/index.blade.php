@extends('layouts.admin')

@section('content')
    <h2>Members: {{ $project->name }}</h2>
    <a class="back-link" href="{{ route('admin.projects.show', $project) }}">Back to project</a>

    @can('manage-project', $project)
        <div class="card section-card">
            <h3>Add a member</h3>
            <form method="POST" action="{{ route('admin.members.store', $project) }}">
                @csrf
                <label>Email <input type="email" name="email" placeholder="teammate@company.com" required></label>
                <label>Role
                    <select name="role">
                        <option value="VIEWER">Viewer</option>
                        <option value="EDITOR">Editor</option>
                        <option value="ADMIN">Admin</option>
                    </select>
                </label>
                <button type="submit">Add</button>
            </form>
            <p class="muted">If they already have a FlagForge account they're added immediately. Otherwise they get an email invitation valid for 7 days.</p>
        </div>
    @endcan

    <div class="card section-card">
        <h3>Members</h3>
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead>
            <tbody>
            @forelse($memberships as $membership)
                <tr>
                    <td>{{ $membership->user->name }}</td>
                    <td>{{ $membership->user->email }}</td>
                    <td>
                        @can('manage-project', $project)
                            <form class="inline" method="POST" action="{{ route('admin.members.update-role', [$project, $membership]) }}">
                                @csrf
                                @method('PATCH')
                                <select name="role" onchange="this.form.submit()">
                                    <option value="VIEWER" {{ $membership->role === 'VIEWER' ? 'selected' : '' }}>Viewer</option>
                                    <option value="EDITOR" {{ $membership->role === 'EDITOR' ? 'selected' : '' }}>Editor</option>
                                    <option value="ADMIN" {{ $membership->role === 'ADMIN' ? 'selected' : '' }}>Admin</option>
                                </select>
                            </form>
                        @else
                            <span class="pill">{{ $membership->role }}</span>
                        @endcan
                    </td>
                    <td>
                        @can('manage-project', $project)
                            <form method="POST" action="{{ route('admin.members.destroy', [$project, $membership]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Remove</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No members yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card section-card">
        <h3>Pending invitations</h3>
        <table>
            <thead><tr><th>Email</th><th>Role</th><th>Expires</th><th></th></tr></thead>
            <tbody>
            @forelse($invitations as $invitation)
                <tr>
                    <td>{{ $invitation->email }}</td>
                    <td><span class="pill">{{ $invitation->role }}</span></td>
                    <td>{{ $invitation->expires_at->diffForHumans() }}</td>
                    <td>
                        @can('manage-project', $project)
                            <form method="POST" action="{{ route('admin.members.invitations.destroy', [$project, $invitation]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Revoke</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No pending invitations.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
