@extends('layouts.admin')

@section('content')
    <h2>
        Flag: {{ $flag->key }}
        <span class="pill">{{ $flag->type }}</span>
        @if($flag->is_critical)
            <span class="badge badge-critical">CRITICAL</span>
        @endif
    </h2>
    <p class="muted page-intro">{{ $project->name }}</p>
    <a class="back-link" href="{{ route('admin.flags.index', $project) }}">Back to flags</a>

    @can('edit-project', $project)
        <div class="card section-card">
            <h3>Edit flag</h3>
            <form method="POST" action="{{ route('admin.flags.update', [$project, $flag]) }}">
                @csrf
                @method('PATCH')
                <label>Description <input type="text" name="description" value="{{ $flag->description }}"></label>
                <label class="checkline">
                    <input type="hidden" name="is_critical" value="0">
                    <input type="checkbox" name="is_critical" value="1" {{ $flag->is_critical ? 'checked' : '' }}>
                    Critical flag
                </label>
                <label class="checkline">
                    <input type="checkbox" name="archived" value="1" {{ $flag->archived_at ? 'checked' : '' }}>
                    Archived
                </label>
                <button type="submit">Save</button>
            </form>
        </div>
    @endcan

    <div class="card section-card">
        <h3>Environment Rules</h3>
        <table>
            <thead><tr><th>Env</th><th>Enabled</th><th>{{ $flag->isString() ? 'Default value' : 'Rollout' }}</th><th>Conditions</th><th>Salt</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($rules as $rule)
                <tr>
                    <td>{{ $rule->environment->key }}</td>
                    <td><span class="badge {{ $rule->enabled ? 'badge-on' : 'badge-off' }}">{{ $rule->enabled ? 'on' : 'off' }}</span></td>
                    <td>{{ $flag->isString() ? ($rule->default_value ?? '—') : $rule->rollout_percentage.'%' }}</td>
                    <td><code>{{ json_encode($rule->conditions ?? []) }}</code></td>
                    <td><code>{{ $rule->salt }}</code></td>
                    <td>
                        @can('edit-project', $project)
                            <form class="inline" method="POST" action="{{ route('admin.rules.update', [$project, $flag, $rule]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="enabled" value="0">
                                <label class="checkline"><input type="checkbox" name="enabled" value="1" {{ $rule->enabled ? 'checked' : '' }}> enabled</label>
                                @if($flag->isString())
                                    <label>Default value <input type="text" name="default_value" value="{{ $rule->default_value }}" size="10"></label>
                                @else
                                    <input type="number" min="0" max="100" name="rollout_percentage" value="{{ $rule->rollout_percentage }}">
                                @endif
                                <label>Country <input type="text" name="conditions[country]" value="{{ $rule->conditions['country'] ?? '' }}" size="6"></label>
                                <label>Device <input type="text" name="conditions[device]" value="{{ $rule->conditions['device'] ?? '' }}" size="6"></label>
                                <label>Min ver <input type="text" name="conditions[app_version_min]" value="{{ $rule->conditions['app_version_min'] ?? '' }}" size="6"></label>
                                <label>Max ver <input type="text" name="conditions[app_version_max]" value="{{ $rule->conditions['app_version_max'] ?? '' }}" size="6"></label>
                                <button type="submit">Update</button>
                            </form>
                            <form class="inline" method="POST" action="{{ route('admin.rules.regenerate-salt', [$project, $flag, $rule]) }}">
                                @csrf
                                <button type="submit">Regenerate Salt</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No environment rules yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="muted">Published rules snapshot</p>
        <pre>{{ json_encode($publishedRules->map(fn($r) => ['env' => $r->environment->key, 'enabled' => $r->enabled, 'rollout' => $r->rollout_percentage, 'default_value' => $r->default_value, 'conditions' => $r->conditions])->values(), JSON_PRETTY_PRINT) }}</pre>
    </div>

    @if($flag->isString())
        <div class="card section-card">
            <h3>Variants</h3>
            <p class="muted">Weighted split used when the rollout matches (targets and segment rules override this per user). Weights for one environment should sum to 100.</p>
            @can('edit-project', $project)
                <form method="POST" action="{{ route('admin.variants.store', [$project, $flag]) }}">
                    @csrf
                    <label>Environment
                        <select name="environment_id">
                            @foreach($project->environments as $environment)
                                <option value="{{ $environment->id }}">{{ $environment->key }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Value <input type="text" name="value" required></label>
                    <label>Weight % <input type="number" name="weight" min="0" max="100" value="0" required></label>
                    <button type="submit">Add variant</button>
                </form>
            @endcan
            <table>
                <thead><tr><th>Env</th><th>Value</th><th>Weight</th><th></th></tr></thead>
                <tbody>
                @forelse($variants as $variant)
                    <tr>
                        <td>{{ $variant->environment->key }}</td>
                        <td><code>{{ $variant->value }}</code></td>
                        <td>{{ $variant->weight }}%</td>
                        <td>
                            @can('edit-project', $project)
                                <form method="POST" action="{{ route('admin.variants.destroy', [$project, $flag, $variant]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit">Remove</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No variants yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div class="card section-card">
        <h3>Targets</h3>
        @can('edit-project', $project)
            <form method="POST" action="{{ route('admin.targets.store', [$project, $flag]) }}">
                @csrf
                <label>Environment
                    <select name="environment_id">
                        @foreach($project->environments as $environment)
                            <option value="{{ $environment->id }}">{{ $environment->key }}</option>
                        @endforeach
                    </select>
                </label>
                <label>User key <input type="text" name="user_key" required></label>
                @if($flag->isString())
                    <label>Value <input type="text" name="string_value" required></label>
                @else
                    <label>Value
                        <select name="value">
                            <option value="1">true</option>
                            <option value="0">false</option>
                        </select>
                    </label>
                @endif
                <button type="submit">Add target</button>
            </form>
        @endcan
        <table>
            <thead><tr><th>Env</th><th>User</th><th>Value</th><th></th></tr></thead>
            <tbody>
            @forelse($targets as $target)
                <tr>
                    <td>{{ $target->environment->key }}</td>
                    <td>{{ $target->user_key }}</td>
                    <td>
                        @if($flag->isString())
                            <code>{{ $target->string_value }}</code>
                        @else
                            <span class="badge {{ $target->value ? 'badge-on' : 'badge-off' }}">{{ $target->value ? 'true' : 'false' }}</span>
                        @endif
                    </td>
                    <td>
                        @can('edit-project', $project)
                            <form method="POST" action="{{ route('admin.targets.destroy', [$project, $flag, $target]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Remove</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No targets yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="muted">Published targets: {{ $publishedTargets->count() }}</p>
    </div>

    <div class="card section-card">
        <h3>Segment Rules</h3>
        @can('edit-project', $project)
            <form method="POST" action="{{ route('admin.segment-rules.store', [$project, $flag]) }}">
                @csrf
                <label>Environment
                    <select name="environment_id">
                        @foreach($project->environments as $environment)
                            <option value="{{ $environment->id }}">{{ $environment->key }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Segment
                    <select name="segment_id">
                        @foreach($flag->project->segments as $segment)
                            <option value="{{ $segment->id }}">{{ $segment->name }}</option>
                        @endforeach
                    </select>
                </label>
                @if($flag->isString())
                    <label>Value <input type="text" name="string_value" required></label>
                @else
                    <label>Value
                        <select name="value">
                            <option value="1">true</option>
                            <option value="0">false</option>
                        </select>
                    </label>
                @endif
                <label>Priority <input type="number" min="0" max="1000" name="priority" value="100"></label>
                <button type="submit">Add segment rule</button>
            </form>
        @endcan
        <table>
            <thead><tr><th>Env</th><th>Segment</th><th>Value</th><th>Priority</th><th></th></tr></thead>
            <tbody>
            @forelse($segmentRules as $segmentRule)
                <tr>
                    <td>{{ $segmentRule->environment->key }}</td>
                    <td>{{ $segmentRule->segment->name }}</td>
                    <td>
                        @if($flag->isString())
                            <code>{{ $segmentRule->string_value }}</code>
                        @else
                            <span class="badge {{ $segmentRule->value ? 'badge-on' : 'badge-off' }}">{{ $segmentRule->value ? 'true' : 'false' }}</span>
                        @endif
                    </td>
                    <td>{{ $segmentRule->priority }}</td>
                    <td>
                        @can('edit-project', $project)
                            <form method="POST" action="{{ route('admin.segment-rules.destroy', [$project, $flag, $segmentRule]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Remove</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No segment rules yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="muted">Published segment rules: {{ $publishedSegmentRules->count() }}</p>
    </div>
@endsection
