@extends('layouts.admin')

@section('content')
    <h2>Projects</h2>
    <p class="muted page-intro">Create and manage feature control boundaries for your products.</p>

    <div class="card section-card">
        <h3>New project</h3>
        <form method="POST" action="{{ route('admin.projects.store') }}">
            @csrf
            <label>Name <input type="text" name="name" required></label>
            <button type="submit">Create Project</button>
        </form>
    </div>

    <div class="card section-card">
        <h3>All projects</h3>
        <table>
            <thead>
                <tr>
                    <th aria-label="Cover"></th>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
            @forelse($projects as $project)
                <tr>
                    <td class="project-cover-cell"><img class="project-thumb" src="{{ \App\Support\Imagery::projectCover($project->id)['thumb'] }}" alt="" width="80" height="50" loading="lazy" decoding="async"></td>
                    <td>{{ $project->id }}</td>
                    <td><a href="{{ route('admin.projects.show', $project) }}">{{ $project->name }}</a></td>
                    <td>{{ $project->created_at?->diffForHumans() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="muted empty-state">
                        <img src="{{ \App\Support\Imagery::EMPTY_PROJECTS }}" alt="" width="240" height="160" loading="lazy" decoding="async">
                        <p>No projects yet. Create your first one above.</p>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
