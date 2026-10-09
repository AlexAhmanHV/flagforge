@extends('layouts.admin')

@section('content')
    <x-page-header :title="$segment->name" description="Users in this segment, identified by user key." :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'Segments' => route('admin.segments.index', $project), $segment->name => null]" />

    @can('edit-project', $project)
        <x-card title="Add member">
            <form method="POST" action="{{ route('admin.segments.members.store', [$project, $segment]) }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label class="field-label" for="segment-user-key">User key</label>
                        <input id="segment-user-key" class="mono" type="text" name="user_key" required @error('user_key') aria-invalid="true" @enderror>
                        @error('user_key') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Add member</button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card title="Members" flush>
        @if($segment->members->isEmpty())
            <x-empty-state text="No members yet." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>User key</th><th>Created</th><th></th></tr></thead>
                    <tbody>
                    @foreach($segment->members as $member)
                        <tr>
                            <td class="mono">{{ $member->user_key }}</td>
                            <td><span class="nowrap" title="{{ $member->created_at }}">{{ $member->created_at?->diffForHumans() }}</span></td>
                            <td class="cell-actions">
                                @can('edit-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.segments.members.destroy', [$project, $segment, $member]) }}">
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
@endsection
