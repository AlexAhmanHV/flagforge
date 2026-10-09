@extends('layouts.admin')

@section('content')
    <img class="project-banner" src="{{ \App\Support\Imagery::projectCover($project->id)['banner'] }}" alt="" width="1200" height="300" decoding="async">
    <h2>Project: {{ $project->name }}</h2>
    <div class="project-toolbar">
        <a class="chip-link" href="{{ route('admin.flags.index', $project) }}">Flags</a>
        <a class="chip-link" href="{{ route('admin.segments.index', $project) }}">Segments</a>
        <a class="chip-link" href="{{ route('admin.api-keys.index', $project) }}">API Keys</a>
        <a class="chip-link" href="{{ route('admin.webhooks.index', $project) }}">Webhooks</a>
        <a class="chip-link" href="{{ route('admin.members.index', $project) }}">Members</a>
    </div>

    @unless($onboarding['complete'])
        <div class="card section-card onboarding-card">
            <h3>Getting started</h3>
            <p class="muted">Three steps to see a flag control a real API response.</p>
            <ul class="onboarding-steps">
                <li>
                    <span class="badge {{ $onboarding['has_flags'] ? 'badge-on' : 'badge-off' }}">{{ $onboarding['has_flags'] ? 'done' : '1' }}</span>
                    <span>Create your first flag</span>
                    <a class="chip-link" href="{{ route('admin.flags.index', $project) }}">{{ $onboarding['has_flags'] ? 'View flags' : 'Create a flag' }}</a>
                </li>
                <li>
                    <span class="badge {{ $onboarding['has_enabled_rule'] ? 'badge-on' : 'badge-off' }}">{{ $onboarding['has_enabled_rule'] ? 'done' : '2' }}</span>
                    <span>Turn it on for an environment</span>
                    <a class="chip-link" href="{{ route('admin.flags.index', $project) }}">Open a flag</a>
                </li>
                <li>
                    <span class="badge {{ $onboarding['has_api_key'] ? 'badge-on' : 'badge-off' }}">{{ $onboarding['has_api_key'] ? 'done' : '3' }}</span>
                    <span>Get an API key and call <code>/v1/evaluate</code></span>
                    <a class="chip-link" href="{{ route('admin.api-keys.index', $project) }}">{{ $onboarding['has_api_key'] ? 'View API keys' : 'Create an API key' }}</a>
                </li>
            </ul>
        </div>
    @endunless

    <div class="split">
        <div class="card stack">
            <h3>Environments</h3>
            <div class="env-grid">
                @foreach($project->environments as $environment)
                    @php($release = $releases[$environment->id] ?? null)
                    @php($envPublishRequests = ($pendingRequests[$environment->id] ?? collect())->whereIn('status', ['PENDING', 'SCHEDULED']))
                    @php($envSnapshots = ($snapshots[$environment->id] ?? collect())->take(5))
                    @php($policy = $policies[$environment->id] ?? null)
                    <article class="env-card">
                        <div class="env-head">
                            <div>
                                <h4>{{ strtoupper($environment->key) }}</h4>
                                <p>{{ $environment->name }}</p>
                            </div>
                            @if($release)
                                <div class="env-versions">
                                    <span class="pill">PUBLISHED v{{ $release->published_version }}</span>
                                    <span class="pill">DRAFT v{{ $release->draft_version }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="env-block">
                            <h5>Policy</h5>
                            @can('manage-project', $project)
                                <form class="compact-form" method="POST" action="{{ route('admin.environments.policy.upsert', [$project, $environment]) }}">
                                    @csrf
                                    <label>Approvals
                                        <input type="number" name="required_approvals" min="1" max="10"
                                            value="{{ $policy?->required_approvals ?? ($environment->key === 'prod' ? max(2, (int) config('flagforge.approval.prod_required_approvals', 2)) : 1) }}">
                                    </label>
                                    <label class="checkline"><input type="hidden" name="require_two_person_for_critical" value="0"><input type="checkbox" name="require_two_person_for_critical" value="1" {{ ($policy?->require_two_person_for_critical ?? true) ? 'checked' : '' }}> 2-person critical</label>
                                    <label class="checkline"><input type="hidden" name="require_break_glass" value="0"><input type="checkbox" name="require_break_glass" value="1" {{ ($policy?->require_break_glass ?? true) ? 'checked' : '' }}> break-glass</label>
                                    <button type="submit">Save Policy</button>
                                </form>
                            @else
                                <p class="muted">Approvals: {{ $policy?->required_approvals ?? '-' }}</p>
                            @endcan
                        </div>

                        <div class="env-block">
                            <h5>Release Actions</h5>
                            <p><a href="{{ route('admin.environments.diff', [$project, $environment]) }}">View draft vs published diff</a></p>
                            @if($environment->key === 'prod')
                                @can('edit-project', $project)
                                    <form class="compact-form" method="POST" action="{{ route('admin.environments.request-publish', [$project, $environment]) }}">
                                        @csrf
                                        <label>Publish note <input type="text" name="note" placeholder="Optional note"></label>
                                        <label>Schedule (optional) <input type="datetime-local" name="scheduled_for"></label>
                                        <button type="submit">Request Publish</button>
                                    </form>
                                @endcan
                            @else
                                @can('manage-project', $project)
                                    <form class="compact-form" method="POST" action="{{ route('admin.environments.publish', [$project, $environment]) }}">
                                        @csrf
                                        <label>Break glass <input type="text" name="break_glass" placeholder="Type CONFIRM"></label>
                                        <button type="submit">Publish Now</button>
                                    </form>
                                @endcan
                            @endif
                        </div>

                        <div class="env-block">
                            <h5>Active Requests</h5>
                            @if($envPublishRequests->isEmpty())
                                <p class="muted">No active requests.</p>
                            @else
                                <div class="request-list">
                                    @foreach($envPublishRequests as $publishRequest)
                                        <div class="request-item">
                                            <div class="request-meta">
                                                <strong>#{{ $publishRequest->id }}</strong>
                                                <span>by {{ $publishRequest->requestedBy?->email }}</span>
                                                <span class="pill">{{ $publishRequest->status }}</span>
                                                <span class="muted">{{ $publishRequest->approvals_count }}/{{ $publishRequest->required_approvals }} approvals</span>
                                                @if($publishRequest->includes_critical_changes)
                                                    <span class="pill role-admin">CRITICAL</span>
                                                @endif
                                                @if($publishRequest->scheduled_for)
                                                    <span class="muted">scheduled {{ $publishRequest->scheduled_for->toDateTimeString() }}</span>
                                                @endif
                                            </div>
                                            @can('manage-project', $project)
                                                <div class="request-actions">
                                                    <form class="inline" method="POST" action="{{ route('admin.publish-requests.approve', [$project, $environment, $publishRequest]) }}">
                                                        @csrf
                                                        <input type="text" name="break_glass" placeholder="CONFIRM">
                                                        <button type="submit">Approve</button>
                                                    </form>
                                                    <form class="inline" method="POST" action="{{ route('admin.publish-requests.reject', [$project, $environment, $publishRequest]) }}">
                                                        @csrf
                                                        <input type="text" name="note" placeholder="Reject reason">
                                                        <button type="submit">Reject</button>
                                                    </form>
                                                </div>
                                            @endcan
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="env-block">
                            <h5>Snapshots</h5>
                            @if($envSnapshots->isEmpty())
                                <p class="muted">No snapshots.</p>
                            @else
                                <div class="snapshot-list">
                                    @foreach($envSnapshots as $snapshot)
                                        <div class="snapshot-item">
                                            <span>v{{ $snapshot->version }}</span>
                                            @can('manage-project', $project)
                                                <form class="inline" method="POST" action="{{ route('admin.environments.rollback', [$project, $environment, $snapshot]) }}">
                                                    @csrf
                                                    <input type="text" name="break_glass" placeholder="CONFIRM">
                                                    <button type="submit">Rollback</button>
                                                </form>
                                            @endcan
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <div class="card">
            <h3>Test Evaluate</h3>
            <p class="muted">Simulate published or draft behavior before rollout.</p>
            <form method="POST" action="{{ route('admin.projects.test-evaluate', $project) }}">
                @csrf
                <label>Environment
                    <select name="environment">
                        @foreach($project->environments as $environment)
                            <option value="{{ $environment->key }}">{{ $environment->key }}</option>
                        @endforeach
                    </select>
                </label>
                <label>User key <input type="text" name="user_key" required></label>
                <label>Mode
                    <select name="mode">
                        <option value="published">published</option>
                        <option value="draft">draft</option>
                    </select>
                </label>
                <label>Country <input type="text" name="context[country]" placeholder="SE"></label>
                <label>Device <input type="text" name="context[device]" placeholder="ios"></label>
                <label>App version <input type="text" name="context[app_version]" placeholder="2.4.1"></label>
                <button type="submit">Run Evaluation</button>
            </form>

            @if(session('evaluation_results'))
                <pre>{{ json_encode(session('evaluation_results'), JSON_PRETTY_PRINT) }}</pre>
            @endif
        </div>
    </div>

    <div class="card section-card">
        <h3>Release Lineage (Latest 50)</h3>
        <table>
            <thead><tr><th>Time</th><th>Environment</th><th>Event</th><th>Actor</th><th>Metadata</th></tr></thead>
            <tbody>
            @forelse($releaseEvents as $event)
                <tr>
                    <td>{{ $event->created_at?->diffForHumans() }}</td>
                    <td>{{ $event->environment?->key }}</td>
                    <td>{{ $event->event_type }}</td>
                    <td>{{ $event->actor?->email ?? 'system' }}</td>
                    <td><code>{{ json_encode($event->metadata ?? [], JSON_UNESCAPED_SLASHES) }}</code></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No release events yet</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
