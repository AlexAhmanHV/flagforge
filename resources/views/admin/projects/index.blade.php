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
                    <th>ID</th>
                    <th>Name</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
            @forelse($projects as $project)
                <tr>
                    <td>{{ $project->id }}</td>
                    <td><a href="{{ route('admin.projects.show', $project) }}">{{ $project->name }}</a></td>
                    <td>{{ $project->created_at?->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No projects yet. Create your first one above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
