@extends('layouts.admin')

@section('content')
    <x-page-header title="Projects" description="Create and manage feature control boundaries for your products." />

    <x-card title="New project">
        <form method="POST" action="{{ route('admin.projects.store') }}">
            @csrf
            <div class="form-row">
                <div class="field">
                    <label class="field-label" for="project-name">Name</label>
                    <input id="project-name" type="text" name="name" required @error('name') aria-invalid="true" @enderror>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="btn btn-primary">Create Project</button>
            </div>
        </form>
    </x-card>

    <x-card title="All projects" flush>
        @if($projects->isEmpty())
            <x-empty-state text="No projects yet. Create your first one above." :image="\App\Support\Imagery::EMPTY_PROJECTS" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th aria-label="Cover"></th>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($projects as $project)
                        <tr>
                            <td class="project-cover-cell"><img class="project-thumb" src="{{ \App\Support\Imagery::projectCover($project->id)['thumb'] }}" alt="" width="80" height="50" loading="lazy" decoding="async"></td>
                            <td class="mono muted">{{ $project->id }}</td>
                            <td><a class="project-name-link" href="{{ route('admin.projects.show', $project) }}">{{ $project->name }}</a></td>
                            <td><span class="nowrap" title="{{ $project->created_at }}">{{ $project->created_at?->diffForHumans() }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection
