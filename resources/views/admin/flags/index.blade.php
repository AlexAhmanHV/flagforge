@extends('layouts.admin')

@section('content')
    <x-page-header title="Flags" description="Create and manage the feature flags for this project." :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'Flags' => null]" />

    @can('edit-project', $project)
        <x-card title="New flag">
            <form method="POST" action="{{ route('admin.flags.store', $project) }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label class="field-label" for="flag-key">Key</label>
                        <input id="flag-key" class="mono" type="text" name="key" required>
                    </div>
                    <div class="field">
                        <label class="field-label" for="flag-description">Description</label>
                        <input id="flag-description" type="text" name="description">
                    </div>
                    <div class="field">
                        <label class="field-label" for="flag-type">Type</label>
                        <select id="flag-type" name="type">
                            <option value="BOOLEAN">Boolean (on/off)</option>
                            <option value="STRING">String (multivariate)</option>
                        </select>
                    </div>
                    <label class="checkbox"><input type="hidden" name="is_critical" value="0"><input type="checkbox" name="is_critical" value="1"> Critical flag</label>
                    <button type="submit" class="btn btn-primary">Create Flag</button>
                </div>
            </form>
        </x-card>
    @endcan

    <x-card title="All flags" flush>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Key</th>
                    <th>Type</th>
                    <th>Critical</th>
                    <th>Archived</th>
                </tr>
                </thead>
                <tbody>
                @forelse($flags as $flag)
                    <tr>
                        <td><a class="mono" href="{{ route('admin.flags.show', [$project, $flag]) }}">{{ $flag->key }}</a></td>
                        <td><x-badge variant="type">{{ $flag->type }}</x-badge></td>
                        <td>
                            @if($flag->is_critical)
                                <x-badge variant="critical">CRITICAL</x-badge>
                            @else
                                <x-badge variant="off">standard</x-badge>
                            @endif
                        </td>
                        <td><x-badge :variant="$flag->archived_at ? 'off' : 'on'">{{ $flag->archived_at ? 'archived' : 'active' }}</x-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty-state text="No flags yet. Create your first one above." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endsection
