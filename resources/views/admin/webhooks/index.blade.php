@extends('layouts.admin')

@section('content')
    <h2>Webhooks: {{ $project->name }}</h2>
    <a class="back-link" href="{{ route('admin.projects.show', $project) }}">Back to project</a>
    <p class="muted page-intro">Get notified when a published config changes, so downstream systems can invalidate their cache instead of polling.</p>

    @if($newSecret)
        <div class="status">
            New signing secret (shown once): <code>{{ $newSecret }}</code>
        </div>
    @endif

    @can('manage-project', $project)
        <div class="card section-card">
            <h3>New endpoint</h3>
            <form method="POST" action="{{ route('admin.webhooks.store', $project) }}">
                @csrf
                <label>URL <input type="url" name="url" placeholder="https://your-app.example.com/webhooks/flagforge" required></label>
                <button type="submit">Create Webhook</button>
            </form>
        </div>
    @endcan

    <div class="card section-card">
        <h3>Endpoints</h3>
        <table>
            <thead><tr><th>URL</th><th>Status</th><th>Recent deliveries</th><th></th></tr></thead>
            <tbody>
            @forelse($endpoints as $endpoint)
                <tr>
                    <td><code>{{ $endpoint->url }}</code></td>
                    <td><span class="badge {{ $endpoint->enabled ? 'badge-on' : 'badge-off' }}">{{ $endpoint->enabled ? 'active' : 'disabled' }}</span></td>
                    <td>
                        @forelse($endpoint->deliveries as $delivery)
                            <span class="badge {{ $delivery->succeeded() ? 'badge-on' : 'badge-off' }}" title="{{ $delivery->event }} &middot; {{ $delivery->created_at?->diffForHumans() }}">
                                {{ $delivery->response_status ?? 'error' }}
                            </span>
                        @empty
                            <span class="muted">No deliveries yet</span>
                        @endforelse
                    </td>
                    <td>
                        @can('manage-project', $project)
                            <form method="POST" action="{{ route('admin.webhooks.destroy', [$project, $endpoint]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Remove</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No webhook endpoints yet. Create one above.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="card section-card">
        <h3>How delivery works</h3>
        <p class="muted">On publish (direct, approved, or scheduled) or rollback, FlagForge sends a signed POST to every active endpoint:</p>
        <pre>POST {{ $endpoints->first()->url ?? 'https://your-app.example.com/webhooks/flagforge' }}
X-FlagForge-Event: environment.published
X-FlagForge-Signature: sha256=&lt;hmac-sha256 of the body, keyed with your endpoint's secret&gt;

{
    "event": "environment.published",
    "project": "{{ $project->name }}",
    "environment": "prod",
    "version": 4,
    "occurred_at": "2026-08-25T12:00:00+00:00"
}</pre>
        <p class="muted">Verify the signature by computing <code>hash_hmac('sha256', $rawBody, $secret)</code> and comparing it to the header before trusting the payload.</p>
    </div>
@endsection
