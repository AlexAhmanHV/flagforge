@extends('layouts.admin')

@section('content')
    <x-page-header title="Members" :description="'Manage who can access '.$project->name.'.'" :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'Members' => null]" />

    @can('manage-project', $project)
        <x-card title="Add a member">
            <form method="POST" action="{{ route('admin.members.store', $project) }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label class="field-label" for="member-email">Email</label>
                        <input id="member-email" type="email" name="email" placeholder="teammate@company.com" required @error('email') aria-invalid="true" @enderror>
                        @error('email') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="field field-narrow">
                        <label class="field-label" for="member-role">Role</label>
                        <select id="member-role" name="role">
                            <option value="VIEWER">Viewer</option>
                            <option value="EDITOR">Editor</option>
                            <option value="ADMIN">Admin</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Add</button>
                </div>
            </form>
            <p class="field-help">If they already have a FlagForge account they're added immediately. Otherwise they get an email invitation valid for 7 days.</p>
        </x-card>
    @endcan

    <x-card title="Members" flush>
        @if($memberships->isEmpty())
            <x-empty-state text="No members yet." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead>
                    <tbody>
                    @foreach($memberships as $membership)
                        <tr>
                            <td>{{ $membership->user->name }}</td>
                            <td>{{ $membership->user->email }}</td>
                            <td>
                                @can('manage-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.members.update-role', [$project, $membership]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="select-compact" aria-label="Role for {{ $membership->user->email }}" onchange="this.form.submit()">
                                            <option value="VIEWER" {{ $membership->role === 'VIEWER' ? 'selected' : '' }}>Viewer</option>
                                            <option value="EDITOR" {{ $membership->role === 'EDITOR' ? 'selected' : '' }}>Editor</option>
                                            <option value="ADMIN" {{ $membership->role === 'ADMIN' ? 'selected' : '' }}>Admin</option>
                                        </select>
                                    </form>
                                @else
                                    <x-badge :variant="'role-'.strtolower($membership->role)">{{ $membership->role }}</x-badge>
                                @endcan
                            </td>
                            <td class="cell-actions">
                                @can('manage-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.members.destroy', [$project, $membership]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <x-card title="Pending invitations" flush>
        @if($invitations->isEmpty())
            <x-empty-state text="No pending invitations." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Email</th><th>Role</th><th>Expires</th><th></th></tr></thead>
                    <tbody>
                    @foreach($invitations as $invitation)
                        <tr>
                            <td>{{ $invitation->email }}</td>
                            <td><x-badge :variant="'role-'.strtolower($invitation->role)">{{ $invitation->role }}</x-badge></td>
                            <td><span class="nowrap" title="{{ $invitation->expires_at }}">{{ $invitation->expires_at->diffForHumans() }}</span></td>
                            <td class="cell-actions">
                                @can('manage-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.members.invitations.destroy', [$project, $invitation]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection
