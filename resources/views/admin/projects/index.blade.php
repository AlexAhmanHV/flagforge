@extends('layouts.admin')

@section('content')
    <h2>Projects</h2>
    <p class="muted">Create and manage feature control boundaries for your products.</p>

    <form method="POST" action="{{ route('admin.projects.store') }}">
        @csrf
        <label>Name <input type="text" name="name" required></label>
        <button type="submit">Create Project</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
        @foreach($projects as $project)
            <tr>
                <td>{{ $project->id }}</td>
                <td><a href="{{ route('admin.projects.show', $project) }}">{{ $project->name }}</a></td>
                <td>{{ $project->created_at }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
