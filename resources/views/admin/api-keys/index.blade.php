@extends('layouts.admin')

@section('content')
    <h2>API Keys: {{ $project->name }}</h2>
    <p><a href="{{ route('admin.projects.show', $project) }}">Back to project</a></p>

    @if($newApiKey)
        <div class="status">
            New API key (shown once): <code>{{ $newApiKey }}</code>
        </div>
    @endif

    @can('manage-project', $project)
        <form method="POST" action="{{ route('admin.api-keys.store', $project) }}">
            @csrf
            <label>Name <input type="text" name="name" required></label>
            <button type="submit">Create API Key</button>
        </form>
    @endcan

    <table>
        <thead><tr><th>Name</th><th>Prefix</th><th>Last used</th><th>Revoked</th><th></th></tr></thead>
        <tbody>
        @foreach($apiKeys as $apiKey)
            <tr>
                <td>{{ $apiKey->name }}</td>
                <td><code>{{ $apiKey->prefix }}</code></td>
                <td>{{ $apiKey->last_used_at }}</td>
                <td>{{ $apiKey->revoked_at ? $apiKey->revoked_at : '-' }}</td>
                <td>
                    @can('manage-project', $project)
                        @if(!$apiKey->revoked_at)
                            <form method="POST" action="{{ route('admin.api-keys.revoke', [$project, $apiKey]) }}">
                                @csrf
                                <input type="text" name="break_glass" placeholder="Type CONFIRM">
                                <button type="submit">Revoke</button>
                            </form>
                        @endif
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
