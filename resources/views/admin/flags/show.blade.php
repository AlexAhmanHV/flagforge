@extends('layouts.admin')

@section('content')
    @php($envOrder = ['dev' => 0, 'staging' => 1, 'prod' => 2])
    <x-page-header class="page-title-mono" :title="$flag->key" :description="$flag->description" :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'Flags' => route('admin.flags.index', $project), $flag->key => null]">
        <div class="cluster page-header-badges">
            <x-badge variant="type">{{ $flag->type }}</x-badge>
            @if($flag->is_critical)
                <x-badge variant="critical">CRITICAL</x-badge>
            @endif
            @if($flag->archived_at)
                <x-badge variant="off">archived</x-badge>
            @endif
        </div>
    </x-page-header>

    @can('edit-project', $project)
        <x-card title="Edit flag">
            <form method="POST" action="{{ route('admin.flags.update', [$project, $flag]) }}">
                @csrf
                @method('PATCH')
                <div class="form-row">
                    <div class="field">
                        <label class="field-label" for="edit-description">Description</label>
                        <input id="edit-description" type="text" name="description" value="{{ $flag->description }}">
                    </div>
                    <label class="checkbox">
                        <input type="hidden" name="is_critical" value="0">
                        <input type="checkbox" name="is_critical" value="1" {{ $flag->is_critical ? 'checked' : '' }}>
                        Critical flag
                    </label>
                    <label class="checkbox">
                        <input type="checkbox" name="archived" value="1" {{ $flag->archived_at ? 'checked' : '' }}>
                        Archived
                    </label>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card title="Environment Rules">
        @if($rules->isEmpty())
            <x-empty-state text="No environment rules yet." />
        @else
            <div class="grid-3 rule-grid">
                @foreach($rules->sortBy(fn ($r) => $envOrder[$r->environment->key] ?? 99)->values() as $rule)
                    @php($envKey = $rule->environment->key)
                    @php($conditions = array_filter($rule->conditions ?? [], fn ($v) => $v !== null && $v !== ''))
                    <div class="rule-panel">
                        <div class="rule-panel-head">
                            <x-badge :variant="in_array($envKey, ['dev', 'staging', 'prod'], true) ? 'env-'.$envKey : 'neutral'">{{ strtoupper($envKey) }}</x-badge>
                            <x-badge :variant="$rule->enabled ? 'on' : 'off'">{{ $rule->enabled ? 'on' : 'off' }}</x-badge>
                        </div>

                        @if($flag->isString())
                            <div class="rule-stat"><span class="section-label">Default value</span> <span class="mono">{{ $rule->default_value ?? '—' }}</span></div>
                        @else
                            <div class="rule-stat">
                                <div class="rule-stat-line"><span class="section-label">Rollout</span> <strong>{{ $rule->rollout_percentage }}%</strong></div>
                                <div class="meter"><span style="width: {{ $rule->rollout_percentage ?? 0 }}%"></span></div>
                            </div>
                        @endif

                        <div class="cluster">
                            @forelse($conditions as $name => $value)
                                <span class="chip">{{ \Illuminate\Support\Str::headline($name) }}: {{ is_array($value) ? implode(', ', $value) : $value }}</span>
                            @empty
                                <span class="subtle">No conditions</span>
                            @endforelse
                        </div>

                        @can('edit-project', $project)
                            <form class="stack rule-form" method="POST" action="{{ route('admin.rules.update', [$project, $flag, $rule]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="enabled" value="0">
                                <label class="switch"><input type="checkbox" name="enabled" value="1" {{ $rule->enabled ? 'checked' : '' }}> Enabled</label>
                                <div class="rule-fields">
                                    @if($flag->isString())
                                        <div class="field">
                                            <label class="field-label" for="default-{{ $rule->id }}">Default value</label>
                                            <input id="default-{{ $rule->id }}" type="text" name="default_value" value="{{ $rule->default_value }}">
                                        </div>
                                    @else
                                        <div class="field">
                                            <label class="field-label" for="rollout-{{ $rule->id }}">Rollout %</label>
                                            <input id="rollout-{{ $rule->id }}" type="number" min="0" max="100" name="rollout_percentage" value="{{ $rule->rollout_percentage }}">
                                        </div>
                                    @endif
                                    <div class="field">
                                        <label class="field-label" for="country-{{ $rule->id }}">Country</label>
                                        <input id="country-{{ $rule->id }}" type="text" name="conditions[country]" value="{{ $rule->conditions['country'] ?? '' }}">
                                    </div>
                                    <div class="field">
                                        <label class="field-label" for="device-{{ $rule->id }}">Device</label>
                                        <input id="device-{{ $rule->id }}" type="text" name="conditions[device]" value="{{ $rule->conditions['device'] ?? '' }}">
                                    </div>
                                    <div class="field">
                                        <label class="field-label" for="vmin-{{ $rule->id }}">Min ver</label>
                                        <input id="vmin-{{ $rule->id }}" type="text" name="conditions[app_version_min]" value="{{ $rule->conditions['app_version_min'] ?? '' }}">
                                    </div>
                                    <div class="field">
                                        <label class="field-label" for="vmax-{{ $rule->id }}">Max ver</label>
                                        <input id="vmax-{{ $rule->id }}" type="text" name="conditions[app_version_max]" value="{{ $rule->conditions['app_version_max'] ?? '' }}">
                                    </div>
                                </div>
                                <div><button type="submit" class="btn btn-primary btn-sm">Update</button></div>
                            </form>
                        @endcan

                        <div class="rule-salt">
                            <div class="rule-salt-value"><span class="section-label">Salt</span> <span class="mono subtle">{{ $rule->salt }}</span></div>
                            @can('edit-project', $project)
                                <form class="inline" method="POST" action="{{ route('admin.rules.regenerate-salt', [$project, $flag, $rule]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-ghost btn-sm">Regenerate Salt</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        <x-code-block class="rules-snapshot" summary="Published rules snapshot" :data="$publishedRules->map(fn($r) => ['env' => $r->environment->key, 'enabled' => $r->enabled, 'rollout' => $r->rollout_percentage, 'default_value' => $r->default_value, 'conditions' => $r->conditions])->values()" />
    </x-card>

    @if($flag->isString())
        <x-card title="Variants">
            <p class="muted">Weighted split used when the rollout matches (targets and segment rules override this per user). Weights for one environment should sum to 100.</p>
            @can('edit-project', $project)
                <form method="POST" action="{{ route('admin.variants.store', [$project, $flag]) }}">
                    @csrf
                    <div class="form-row">
                        <div class="field field-narrow">
                            <label class="field-label" for="variant-environment">Environment</label>
                            <select id="variant-environment" name="environment_id">
                                @foreach($project->environments as $environment)
                                    <option value="{{ $environment->id }}">{{ $environment->key }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="field-label" for="variant-value">Value</label>
                            <input id="variant-value" class="mono" type="text" name="value" required>
                        </div>
                        <div class="field field-narrow">
                            <label class="field-label" for="variant-weight">Weight %</label>
                            <input id="variant-weight" type="number" name="weight" min="0" max="100" value="0" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Add variant</button>
                    </div>
                </form>
            @endcan
        <div class="card-table">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Env</th><th>Value</th><th>Weight</th><th></th></tr></thead>
                    <tbody>
                    @forelse($variants as $variant)
                        <tr>
                            <td><x-badge :variant="in_array($variant->environment->key, ['dev', 'staging', 'prod'], true) ? 'env-'.$variant->environment->key : 'neutral'">{{ $variant->environment->key }}</x-badge></td>
                            <td><x-badge>{{ $variant->value }}</x-badge></td>
                            <td>{{ $variant->weight }}%</td>
                            <td class="actions">
                                @can('edit-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.variants.destroy', [$project, $flag, $variant]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state text="No variants yet." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        </x-card>
    @endif

    <x-card title="Targets">
        <x-slot:actions><span class="subtle">Published targets: {{ $publishedTargets->count() }}</span></x-slot:actions>
        @can('edit-project', $project)
            <form method="POST" action="{{ route('admin.targets.store', [$project, $flag]) }}">
                @csrf
                <div class="form-row">
                    <div class="field field-narrow">
                        <label class="field-label" for="target-environment">Environment</label>
                        <select id="target-environment" name="environment_id">
                            @foreach($project->environments as $environment)
                                <option value="{{ $environment->id }}">{{ $environment->key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="field-label" for="target-user-key">User key</label>
                        <input id="target-user-key" class="mono" type="text" name="user_key" required>
                    </div>
                    @if($flag->isString())
                        <div class="field">
                            <label class="field-label" for="target-value">Value</label>
                            <input id="target-value" class="mono" type="text" name="string_value" required>
                        </div>
                    @else
                        <div class="field field-narrow">
                            <label class="field-label" for="target-value">Value</label>
                            <select id="target-value" name="value">
                                <option value="1">true</option>
                                <option value="0">false</option>
                            </select>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary">Add target</button>
                </div>
            </form>
        @endcan
        <div class="card-table">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Env</th><th>User</th><th>Value</th><th></th></tr></thead>
                    <tbody>
                    @forelse($targets as $target)
                        <tr>
                            <td><x-badge :variant="in_array($target->environment->key, ['dev', 'staging', 'prod'], true) ? 'env-'.$target->environment->key : 'neutral'">{{ $target->environment->key }}</x-badge></td>
                            <td class="mono">{{ $target->user_key }}</td>
                            <td>
                                @if($flag->isString())
                                    <x-badge>{{ $target->string_value }}</x-badge>
                                @else
                                    <x-badge :variant="$target->value ? 'on' : 'off'">{{ $target->value ? 'true' : 'false' }}</x-badge>
                                @endif
                            </td>
                            <td class="actions">
                                @can('edit-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.targets.destroy', [$project, $flag, $target]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty-state text="No targets yet." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </x-card>

    <x-card title="Segment Rules">
        <x-slot:actions><span class="subtle">Published segment rules: {{ $publishedSegmentRules->count() }}</span></x-slot:actions>
        @can('edit-project', $project)
            <form method="POST" action="{{ route('admin.segment-rules.store', [$project, $flag]) }}">
                @csrf
                <div class="form-row">
                    <div class="field field-narrow">
                        <label class="field-label" for="sr-environment">Environment</label>
                        <select id="sr-environment" name="environment_id">
                            @foreach($project->environments as $environment)
                                <option value="{{ $environment->id }}">{{ $environment->key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="field-label" for="sr-segment">Segment</label>
                        <select id="sr-segment" name="segment_id">
                            @foreach($flag->project->segments as $segment)
                                <option value="{{ $segment->id }}">{{ $segment->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($flag->isString())
                        <div class="field">
                            <label class="field-label" for="sr-value">Value</label>
                            <input id="sr-value" class="mono" type="text" name="string_value" required>
                        </div>
                    @else
                        <div class="field field-narrow">
                            <label class="field-label" for="sr-value">Value</label>
                            <select id="sr-value" name="value">
                                <option value="1">true</option>
                                <option value="0">false</option>
                            </select>
                        </div>
                    @endif
                    <div class="field field-narrow">
                        <label class="field-label" for="sr-priority">Priority</label>
                        <input id="sr-priority" type="number" min="0" max="1000" name="priority" value="100">
                    </div>
                    <button type="submit" class="btn btn-primary">Add segment rule</button>
                </div>
            </form>
        @endcan
        <div class="card-table">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Env</th><th>Segment</th><th>Value</th><th>Priority</th><th></th></tr></thead>
                    <tbody>
                    @forelse($segmentRules as $segmentRule)
                        <tr>
                            <td><x-badge :variant="in_array($segmentRule->environment->key, ['dev', 'staging', 'prod'], true) ? 'env-'.$segmentRule->environment->key : 'neutral'">{{ $segmentRule->environment->key }}</x-badge></td>
                            <td>{{ $segmentRule->segment->name }}</td>
                            <td>
                                @if($flag->isString())
                                    <x-badge>{{ $segmentRule->string_value }}</x-badge>
                                @else
                                    <x-badge :variant="$segmentRule->value ? 'on' : 'off'">{{ $segmentRule->value ? 'true' : 'false' }}</x-badge>
                                @endif
                            </td>
                            <td>{{ $segmentRule->priority }}</td>
                            <td class="actions">
                                @can('edit-project', $project)
                                    <form class="inline" method="POST" action="{{ route('admin.segment-rules.destroy', [$project, $flag, $segmentRule]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state text="No segment rules yet." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </x-card>
@endsection
