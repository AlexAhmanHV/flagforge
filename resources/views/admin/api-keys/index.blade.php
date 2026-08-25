@extends('layouts.admin')

@section('content')
    <h2>API Keys: {{ $project->name }}</h2>
    <a class="back-link" href="{{ route('admin.projects.show', $project) }}">Back to project</a>

    @if($newApiKey)
        <div class="status">
            New API key (shown once): <code>{{ $newApiKey }}</code>
        </div>
    @endif

    @can('manage-project', $project)
        <div class="card section-card">
            <h3>New API key</h3>
            <form method="POST" action="{{ route('admin.api-keys.store', $project) }}">
                @csrf
                <label>Name <input type="text" name="name" required></label>
                <button type="submit">Create API Key</button>
            </form>
        </div>
    @endcan

    <div class="card section-card">
        <h3>All API keys</h3>
        <table>
            <thead><tr><th>Name</th><th>Prefix</th><th>Last used</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($apiKeys as $apiKey)
                <tr>
                    <td>{{ $apiKey->name }}</td>
                    <td><code>{{ $apiKey->prefix }}</code></td>
                    <td>{{ $apiKey->last_used_at?->diffForHumans() ?? 'never' }}</td>
                    <td><span class="badge {{ $apiKey->revoked_at ? 'badge-off' : 'badge-on' }}">{{ $apiKey->revoked_at ? 'revoked' : 'active' }}</span></td>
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
            @empty
                <tr><td colspan="5" class="muted">No API keys yet. Create your first one above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
