@extends('layouts.admin')

@section('content')
    <h2>Flag: {{ $flag->key }} ({{ $project->name }})</h2>
    <p><a href="{{ route('admin.flags.index', $project) }}">Back to flags</a></p>

    @can('edit-project', $project)
        <h3>Edit flag</h3>
        <form method="POST" action="{{ route('admin.flags.update', [$project, $flag]) }}">
            @csrf
            @method('PATCH')
            <label>Description <input type="text" name="description" value="{{ $flag->description }}"></label>
            <label>
                <input type="hidden" name="is_critical" value="0">
                <input type="checkbox" name="is_critical" value="1" {{ $flag->is_critical ? 'checked' : '' }}>
                Critical flag
            </label>
            <label>
                Archived
                <input type="checkbox" name="archived" value="1" {{ $flag->archived_at ? 'checked' : '' }}>
            </label>
            <button type="submit">Save</button>
        </form>
    @endcan

    <h3>Environment Rules</h3>
    <table>
        <thead><tr><th>Env</th><th>Enabled</th><th>Rollout</th><th>Conditions</th><th>Salt</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach($rules as $rule)
            <tr>
                <td>{{ $rule->environment->key }}</td>
                <td>{{ $rule->enabled ? 'true' : 'false' }}</td>
                <td>{{ $rule->rollout_percentage }}%</td>
                <td><code>{{ json_encode($rule->conditions ?? []) }}</code></td>
                <td><code>{{ $rule->salt }}</code></td>
                <td>
                    @can('edit-project', $project)
                        <form class="inline" method="POST" action="{{ route('admin.rules.update', [$project, $flag, $rule]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="enabled" value="0">
                            <label><input type="checkbox" name="enabled" value="1" {{ $rule->enabled ? 'checked' : '' }}> enabled</label>
                            <input type="number" min="0" max="100" name="rollout_percentage" value="{{ $rule->rollout_percentage }}">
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
        @endforeach
        </tbody>
    </table>
    <p>Published rules snapshot:</p>
    <pre>{{ json_encode($publishedRules->map(fn($r) => ['env' => $r->environment->key, 'enabled' => $r->enabled, 'rollout' => $r->rollout_percentage, 'conditions' => $r->conditions])->values(), JSON_PRETTY_PRINT) }}</pre>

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
            <label>Value
                <select name="value">
                    <option value="1">true</option>
                    <option value="0">false</option>
                </select>
            </label>
            <button type="submit">Add target</button>
        </form>
    @endcan
    <table>
        <thead><tr><th>Env</th><th>User</th><th>Value</th><th></th></tr></thead>
        <tbody>
        @foreach($targets as $target)
            <tr>
                <td>{{ $target->environment->key }}</td>
                <td>{{ $target->user_key }}</td>
                <td>{{ $target->value ? 'true' : 'false' }}</td>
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
        @endforeach
        </tbody>
    </table>
    <p>Published targets: {{ $publishedTargets->count() }}</p>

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
            <label>Value
                <select name="value">
                    <option value="1">true</option>
                    <option value="0">false</option>
                </select>
            </label>
            <label>Priority <input type="number" min="0" max="1000" name="priority" value="100"></label>
            <button type="submit">Add segment rule</button>
        </form>
    @endcan
    <table>
        <thead><tr><th>Env</th><th>Segment</th><th>Value</th><th>Priority</th><th></th></tr></thead>
        <tbody>
        @foreach($segmentRules as $segmentRule)
            <tr>
                <td>{{ $segmentRule->environment->key }}</td>
                <td>{{ $segmentRule->segment->name }}</td>
                <td>{{ $segmentRule->value ? 'true' : 'false' }}</td>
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
        @endforeach
        </tbody>
    </table>
    <p>Published segment rules: {{ $publishedSegmentRules->count() }}</p>
@endsection
