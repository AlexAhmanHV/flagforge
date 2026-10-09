@extends('layouts.admin')

@section('content')
    @php
        $diffClass = fn ($type) => match ($type) {
            'ADDED_DRAFT' => 'diff-added',
            'REMOVED_IN_DRAFT' => 'diff-removed',
            default => 'diff-changed',
        };
    @endphp

    <x-page-header :title="'Draft vs published · '.$environment->key" description="Review draft vs published delta before approving production changes." :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => route('admin.projects.show', $project), 'Diff: '.$environment->key => null]">
        <x-slot:actions>
            <a class="btn btn-ghost" href="{{ route('admin.projects.show', $project) }}">Back to project</a>
        </x-slot:actions>
    </x-page-header>

    <div class="stat-grid diff-summary">
        <div class="stat"><span class="stat-label">Total changes</span><span class="stat-value">{{ $diff['summary']['total_changes'] }}</span></div>
        <div class="stat"><span class="stat-label">Rules</span><span class="stat-value">{{ $diff['summary']['rules'] }}</span></div>
        <div class="stat"><span class="stat-label">Targets</span><span class="stat-value">{{ $diff['summary']['targets'] }}</span></div>
        <div class="stat"><span class="stat-label">Segment rules</span><span class="stat-value">{{ $diff['summary']['segment_rules'] }}</span></div>
    </div>

    <x-card title="Rules Diff" flush>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Flag</th><th>Type</th><th>Changed by</th></tr></thead>
                <tbody>
                @forelse($diff['rules'] as $change)
                    <tr class="{{ $diffClass($change['type']) }}">
                        <td class="mono">{{ $change['flag_key'] ?? '#'.$change['flag_id'] }}</td>
                        <td class="mono">{{ $change['type'] }}</td>
                        <td>{{ $change['changed_by'] ?? 'unknown' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-empty-state text="No rule changes" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(!empty($diff['rules']))
            <div class="card-section">
                <x-code-block summary="Raw diff" :data="$diff['rules']" />
            </div>
        @endif
    </x-card>

    <x-card title="Targets Diff" flush>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Flag</th><th>Key</th><th>Type</th></tr></thead>
                <tbody>
                @forelse($diff['targets'] as $change)
                    <tr class="{{ $diffClass($change['type']) }}">
                        <td class="mono">{{ $change['flag_key'] ?? '-' }}</td>
                        <td class="mono">{{ $change['key'] }}</td>
                        <td class="mono">{{ $change['type'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-empty-state text="No target changes" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(!empty($diff['targets']))
            <div class="card-section">
                <x-code-block summary="Raw diff" :data="$diff['targets']" />
            </div>
        @endif
    </x-card>

    <x-card title="Segment Rules Diff" flush>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Flag</th><th>Segment</th><th>Type</th></tr></thead>
                <tbody>
                @forelse($diff['segment_rules'] as $change)
                    <tr class="{{ $diffClass($change['type']) }}">
                        <td class="mono">{{ $change['flag_key'] ?? '-' }}</td>
                        <td class="mono">{{ $change['segment'] ?? '-' }}</td>
                        <td class="mono">{{ $change['type'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-empty-state text="No segment rule changes" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(!empty($diff['segment_rules']))
            <div class="card-section">
                <x-code-block summary="Raw diff" :data="$diff['segment_rules']" />
            </div>
        @endif
    </x-card>
@endsection
