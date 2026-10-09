@extends('layouts.admin')

@section('content')
    <x-page-header title="Segments" description="Reusable groups of users you can target from flag rules." :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'Segments' => null]" />

    @can('edit-project', $project)
        <x-card title="New segment">
            <form method="POST" action="{{ route('admin.segments.store', $project) }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label class="field-label" for="segment-name">Name</label>
                        <input id="segment-name" type="text" name="name" required @error('name') aria-invalid="true" @enderror>
                        @error('name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Create Segment</button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card title="All segments" flush>
        @if($segments->isEmpty())
            <x-empty-state text="No segments yet. Create your first one above." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Name</th><th class="num">Members</th></tr></thead>
                    <tbody>
                    @foreach($segments as $segment)
                        <tr>
                            <td><a class="project-name-link" href="{{ route('admin.segments.show', [$project, $segment]) }}">{{ $segment->name }}</a></td>
                            <td class="num">{{ $segment->members_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection
