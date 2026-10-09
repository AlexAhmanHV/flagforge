@extends('layouts.admin')

@section('content')
    <x-page-header title="API Keys" :description="'Keys that let your applications fetch flag configs from '.$project->name.'.'" :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'API Keys' => null]" />

    @if($newApiKey)
        <x-card title="New API key (shown once)">
            <div class="card-section secret-reveal">
                <code class="mono">{{ $newApiKey }}</code>
                <button type="button" class="btn btn-secondary btn-sm copy-btn"
                        onclick="navigator.clipboard.writeText(this.dataset.copy).then(() => { this.textContent = 'Copied'; setTimeout(() => this.textContent = 'Copy', 1500) })"
                        data-copy="{{ $newApiKey }}">Copy</button>
            </div>
        </x-card>
    @endif

    @can('manage-project', $project)
        <x-card title="New API key">
            <form method="POST" action="{{ route('admin.api-keys.store', $project) }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label class="field-label" for="api-key-name">Name</label>
                        <input id="api-key-name" type="text" name="name" required @error('name') aria-invalid="true" @enderror>
                        @error('name') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Create API Key</button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card title="All API keys" flush>
        @if($apiKeys->isEmpty())
            <x-empty-state text="No API keys yet. Create your first one above." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Name</th><th>Prefix</th><th>Last used</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach($apiKeys as $apiKey)
                        <tr>
                            <td>{{ $apiKey->name }}</td>
                            <td><code class="mono">{{ $apiKey->prefix }}</code></td>
                            <td>
                                @if($apiKey->last_used_at)
                                    <span class="nowrap" title="{{ $apiKey->last_used_at }}">{{ $apiKey->last_used_at->diffForHumans() }}</span>
                                @else
                                    <span class="muted">never</span>
                                @endif
                            </td>
                            <td><x-badge :variant="$apiKey->revoked_at ? 'off' : 'on'">{{ $apiKey->revoked_at ? 'revoked' : 'active' }}</x-badge></td>
                            <td class="cell-actions">
                                @can('manage-project', $project)
                                    @if(!$apiKey->revoked_at)
                                        <form class="inline" method="POST" action="{{ route('admin.api-keys.revoke', [$project, $apiKey]) }}">
                                            @csrf
                                            <input type="text" name="break_glass" class="input-compact" placeholder="Type CONFIRM" aria-label="Type CONFIRM to revoke {{ $apiKey->name }}">
                                            <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                        </form>
                                    @endif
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
