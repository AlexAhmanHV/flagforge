@extends('layouts.admin')

@section('content')
    <x-page-header title="Webhooks" description="Get notified when a published config changes, so downstream systems can invalidate their cache instead of polling." :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'Webhooks' => null]" />

    @if($newSecret)
        <x-card title="New signing secret (shown once)">
            <div class="card-section secret-reveal">
                <code class="mono">{{ $newSecret }}</code>
                <button type="button" class="btn btn-secondary btn-sm copy-btn"
                        onclick="navigator.clipboard.writeText(this.dataset.copy).then(() => { this.textContent = 'Copied'; setTimeout(() => this.textContent = 'Copy', 1500) })"
                        data-copy="{{ $newSecret }}">Copy</button>
            </div>
        </x-card>
    @endif

    @can('manage-project', $project)
        <x-card title="New endpoint">
            <form method="POST" action="{{ route('admin.webhooks.store', $project) }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label class="field-label" for="webhook-url">URL</label>
                        <input id="webhook-url" type="url" name="url" placeholder="https://your-app.example.com/webhooks/flagforge" required @error('url') aria-invalid="true" @enderror>
                        @error('url') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Create Webhook</button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card title="Endpoints" flush>
        @if($endpoints->isEmpty())
            <x-empty-state text="No webhook endpoints yet. Create one above." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>URL</th><th>Status</th><th>Recent deliveries</th><th></th></tr></thead>
                    <tbody>
                    @foreach($endpoints as $endpoint)
                        <tr>
                            <td><code class="mono webhook-url" title="{{ $endpoint->url }}">{{ $endpoint->url }}</code></td>
                            <td><x-badge :variant="$endpoint->enabled ? 'on' : 'off'">{{ $endpoint->enabled ? 'active' : 'disabled' }}</x-badge></td>
                            <td>
                                <div class="cluster">
                                    @forelse($endpoint->deliveries as $delivery)
                                        <x-badge :variant="$delivery->succeeded() ? 'on' : 'critical'" title="{{ $delivery->event }} &middot; {{ $delivery->created_at?->diffForHumans() }}">{{ $delivery->response_status ?? 'error' }}</x-badge>
                                    @empty
                                        <span class="muted">No deliveries yet</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="cell-actions">
                                @can('manage-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.webhooks.destroy', [$project, $endpoint]) }}">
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

    <x-card title="How delivery works">
        <p class="muted">On publish (direct, approved, or scheduled) or rollback, FlagForge sends a signed POST to every active endpoint:</p>
        <pre class="delivery-sample">POST {{ $endpoints->first()->url ?? 'https://your-app.example.com/webhooks/flagforge' }}
X-FlagForge-Event: environment.published
X-FlagForge-Signature: sha256=&lt;hmac-sha256 of the body, keyed with your endpoint's secret&gt;

{
    "event": "environment.published",
    "project": "{{ $project->name }}",
    "environment": "prod",
    "version": 4,
    "occurred_at": "2026-08-25T12:00:00+00:00"
}</pre>
        <p class="muted">Verify the signature by computing <code class="mono">hash_hmac('sha256', $rawBody, $secret)</code> and comparing it to the header before trusting the payload.</p>
    </x-card>
@endsection
