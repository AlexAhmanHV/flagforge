@extends('layouts.admin')

@section('content')
    <img class="project-banner" src="{{ \App\Support\Imagery::projectCover($project->id)['banner'] }}" alt="" width="1200" height="300" decoding="async">
    <x-page-header :title="$project->name" description="Environments, releases and approvals for this project." :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => null]" />

    @unless($onboarding['complete'])
        <x-card title="Getting started">
            <p class="muted">Three steps to see a flag control a real API response.</p>
            <ul class="onboarding-steps">
                <li>
                    <x-badge :variant="$onboarding['has_flags'] ? 'on' : 'neutral'">{{ $onboarding['has_flags'] ? 'done' : '1' }}</x-badge>
                    <span>Create your first flag</span>
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.flags.index', $project) }}">{{ $onboarding['has_flags'] ? 'View flags' : 'Create a flag' }}</a>
                </li>
                <li>
                    <x-badge :variant="$onboarding['has_enabled_rule'] ? 'on' : 'neutral'">{{ $onboarding['has_enabled_rule'] ? 'done' : '2' }}</x-badge>
                    <span>Turn it on for an environment</span>
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.flags.index', $project) }}">Open a flag</a>
                </li>
                <li>
                    <x-badge :variant="$onboarding['has_api_key'] ? 'on' : 'neutral'">{{ $onboarding['has_api_key'] ? 'done' : '3' }}</x-badge>
                    <span>Get an API key and call <code>/v1/evaluate</code></span>
                    <a class="btn btn-ghost btn-sm" href="{{ route('admin.api-keys.index', $project) }}">{{ $onboarding['has_api_key'] ? 'View API keys' : 'Create an API key' }}</a>
                </li>
            </ul>
        </x-card>
    @endunless

    @php($envOrder = ['dev' => 0, 'staging' => 1, 'prod' => 2])
    <div class="grid-3 overview-envs">
        @foreach($project->environments->sortBy(fn ($e) => $envOrder[$e->key] ?? 99)->values() as $environment)
            @php($release = $releases[$environment->id] ?? null)
            @php($envPublishRequests = ($pendingRequests[$environment->id] ?? collect())->whereIn('status', ['PENDING', 'SCHEDULED']))
            @php($envSnapshots = ($snapshots[$environment->id] ?? collect())->take(5))
            @php($policy = $policies[$environment->id] ?? null)
            <x-card :title="$environment->name">
                <x-slot:actions>
                    <x-badge :variant="in_array($environment->key, ['dev', 'staging', 'prod'], true) ? 'env-'.$environment->key : 'neutral'">{{ strtoupper($environment->key) }}</x-badge>
                </x-slot:actions>

                <div class="card-section">
                    <h3 class="section-label">Release</h3>
                    @if($release)
                        <div class="release-badges">
                            <x-badge variant="on">Published v{{ $release->published_version }}</x-badge>
                            <x-badge variant="neutral">Draft v{{ $release->draft_version }}</x-badge>
                        </div>
                    @endif
                    <p><a class="btn btn-ghost btn-sm diff-link" href="{{ route('admin.environments.diff', [$project, $environment]) }}">View draft vs published diff</a></p>
                </div>

                <div class="card-section">
                    <h3 class="section-label">Policy</h3>
                    @can('manage-project', $project)
                        <form class="stack" method="POST" action="{{ route('admin.environments.policy.upsert', [$project, $environment]) }}">
                            @csrf
                            <div class="field">
                                <label class="field-label" for="approvals-{{ $environment->id }}">Approvals</label>
                                <input id="approvals-{{ $environment->id }}" type="number" name="required_approvals" min="1" max="10"
                                    value="{{ $policy?->required_approvals ?? ($environment->key === 'prod' ? max(2, (int) config('flagforge.approval.prod_required_approvals', 2)) : 1) }}">
                            </div>
                            <label class="checkbox"><input type="hidden" name="require_two_person_for_critical" value="0"><input type="checkbox" name="require_two_person_for_critical" value="1" {{ ($policy?->require_two_person_for_critical ?? true) ? 'checked' : '' }}> 2-person critical</label>
                            <label class="checkbox"><input type="hidden" name="require_break_glass" value="0"><input type="checkbox" name="require_break_glass" value="1" {{ ($policy?->require_break_glass ?? true) ? 'checked' : '' }}> break-glass</label>
                            <div><button type="submit" class="btn btn-secondary btn-sm">Save Policy</button></div>
                        </form>
                    @else
                        <p class="muted">Approvals: {{ $policy?->required_approvals ?? '-' }}</p>
                    @endcan
                </div>

                <div class="card-section">
                    <h3 class="section-label">Publish</h3>
                    @if($environment->key === 'prod')
                        @can('edit-project', $project)
                            <form class="stack" method="POST" action="{{ route('admin.environments.request-publish', [$project, $environment]) }}">
                                @csrf
                                <div class="field">
                                    <label class="field-label" for="note-{{ $environment->id }}">Publish note</label>
                                    <input id="note-{{ $environment->id }}" type="text" name="note" placeholder="Optional note">
                                </div>
                                <div class="field">
                                    <label class="field-label" for="schedule-{{ $environment->id }}">Schedule (optional)</label>
                                    <input id="schedule-{{ $environment->id }}" type="datetime-local" name="scheduled_for">
                                </div>
                                <div><button type="submit" class="btn btn-primary">Request Publish</button></div>
                            </form>
                        @endcan
                    @else
                        @can('manage-project', $project)
                            <form class="stack" method="POST" action="{{ route('admin.environments.publish', [$project, $environment]) }}">
                                @csrf
                                <div class="field">
                                    <label class="field-label" for="break-glass-{{ $environment->id }}">Break glass</label>
                                    <input id="break-glass-{{ $environment->id }}" type="text" name="break_glass" placeholder="Type CONFIRM">
                                </div>
                                <div><button type="submit" class="btn btn-primary">Publish Now</button></div>
                            </form>
                        @endcan
                    @endif
                </div>

                <div class="card-section">
                    <h3 class="section-label">Active requests</h3>
                    @if($envPublishRequests->isEmpty())
                        <p class="muted">No active requests.</p>
                    @else
                        <ul class="item-list">
                            @foreach($envPublishRequests as $publishRequest)
                                <li>
                                    <div class="item-meta">
                                        <strong class="mono">#{{ $publishRequest->id }}</strong>
                                        <span>by {{ $publishRequest->requestedBy?->email }}</span>
                                        <x-badge>{{ $publishRequest->status }}</x-badge>
                                        <span class="subtle">{{ $publishRequest->approvals_count }}/{{ $publishRequest->required_approvals }} approvals</span>
                                        @if($publishRequest->includes_critical_changes)
                                            <x-badge variant="critical">CRITICAL</x-badge>
                                        @endif
                                        @if($publishRequest->scheduled_for)
                                            <span class="subtle">scheduled {{ $publishRequest->scheduled_for->toDateTimeString() }}</span>
                                        @endif
                                    </div>
                                    @can('manage-project', $project)
                                        <div class="item-actions">
                                            <form class="row-form" method="POST" action="{{ route('admin.publish-requests.approve', [$project, $environment, $publishRequest]) }}">
                                                @csrf
                                                <input type="text" name="break_glass" placeholder="CONFIRM" class="input-compact" aria-label="Break glass for request #{{ $publishRequest->id }}">
                                                <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                                            </form>
                                            <form class="row-form" method="POST" action="{{ route('admin.publish-requests.reject', [$project, $environment, $publishRequest]) }}">
                                                @csrf
                                                <input type="text" name="note" placeholder="Reject reason" class="input-compact" aria-label="Reject reason for request #{{ $publishRequest->id }}">
                                                <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                            </form>
                                        </div>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="card-section">
                    <h3 class="section-label">Snapshots</h3>
                    @if($envSnapshots->isEmpty())
                        <p class="muted">No snapshots.</p>
                    @else
                        <ul class="item-list">
                            @foreach($envSnapshots as $snapshot)
                                <li class="snapshot-row">
                                    <span class="mono">v{{ $snapshot->version }}</span>
                                    @can('manage-project', $project)
                                        <form class="row-form" method="POST" action="{{ route('admin.environments.rollback', [$project, $environment, $snapshot]) }}">
                                            @csrf
                                            <input type="text" name="break_glass" placeholder="CONFIRM" class="input-compact" aria-label="Break glass for rollback to v{{ $snapshot->version }}">
                                            <button type="submit" class="btn btn-danger btn-sm">Rollback</button>
                                        </form>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </x-card>
        @endforeach
    </div>

    <x-card title="Test Evaluate">
        <p class="muted">Simulate published or draft behavior before rollout.</p>
        <form method="POST" action="{{ route('admin.projects.test-evaluate', $project) }}">
            @csrf
            <div class="form-row">
                <div class="field field-narrow">
                    <label class="field-label" for="te-environment">Environment</label>
                    <select id="te-environment" name="environment">
                        @foreach($project->environments->sortBy(fn ($e) => $envOrder[$e->key] ?? 99)->values() as $environment)
                            <option value="{{ $environment->key }}">{{ $environment->key }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="te-user-key">User key</label>
                    <input id="te-user-key" type="text" name="user_key" required>
                </div>
                <div class="field">
                    <label class="field-label" for="te-mode">Mode</label>
                    <select id="te-mode" name="mode">
                        <option value="published">published</option>
                        <option value="draft">draft</option>
                    </select>
                </div>
                <div class="field field-narrow">
                    <label class="field-label" for="te-country">Country</label>
                    <input id="te-country" type="text" name="context[country]" placeholder="SE">
                </div>
                <div class="field field-narrow">
                    <label class="field-label" for="te-device">Device</label>
                    <input id="te-device" type="text" name="context[device]" placeholder="ios">
                </div>
                <div class="field field-narrow">
                    <label class="field-label" for="te-app-version">App version</label>
                    <input id="te-app-version" type="text" name="context[app_version]" placeholder="2.4.1">
                </div>
                <button type="submit" class="btn btn-primary">Run Evaluation</button>
            </div>
        </form>

        @if(session('evaluation_results'))
            <x-code-block class="te-results" open summary="Evaluation results" :data="session('evaluation_results')" />
        @endif
    </x-card>

    <x-card title="Release Lineage (Latest 50)">
        @if($releaseEvents->isEmpty())
            <x-empty-state text="No release events yet" />
        @else
            <ul class="timeline">
                @foreach($releaseEvents as $event)
                    <li>
                        <div class="item-meta">
                            <x-badge>{{ $event->event_type }}</x-badge>
                            <span class="mono">{{ $event->environment?->key }}</span>
                            <span>{{ $event->actor?->email ?? 'system' }}</span>
                            <span class="nowrap subtle" title="{{ $event->created_at }}">{{ $event->created_at?->diffForHumans() }}</span>
                        </div>
                        @if(!empty($event->metadata))
                            <div class="subtle mono timeline-meta">{{ json_encode($event->metadata, JSON_UNESCAPED_SLASHES) }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
@endsection
