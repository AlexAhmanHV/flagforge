<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSegmentMemberRequest;
use App\Http\Requests\Admin\StoreSegmentRequest;
use App\Models\Project;
use App\Models\Segment;
use App\Models\SegmentMember;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;

class SegmentController extends Controller
{
    public function index(Project $project)
    {
        $this->authorize('view-project', $project);

        return view('admin.segments.index', [
            'project' => $project,
            'segments' => $project->segments()->withCount('members')->orderBy('name')->get(),
        ]);
    }

    public function store(Project $project, StoreSegmentRequest $request, AuditLogger $auditLogger, ConfigCacheVersionService $cacheVersionService)
    {
        $this->authorize('edit-project', $project);

        $segment = $project->segments()->create($request->validated());
        $cacheVersionService->bump($project->id);
        $auditLogger->log('SEGMENT_CREATED', 'Segment', (string) $segment->id, null, $segment->toArray(), $request->user());

        return back()->with('status', 'Segment created.');
    }

    public function show(Project $project, Segment $segment)
    {
        $this->authorize('view-project', $project);
        abort_unless($segment->project_id === $project->id, 404);

        return view('admin.segments.show', [
            'project' => $project,
            'segment' => $segment->load('members'),
        ]);
    }

    public function addMember(Project $project, Segment $segment, StoreSegmentMemberRequest $request, AuditLogger $auditLogger, ConfigCacheVersionService $cacheVersionService)
    {
        $this->authorize('edit-project', $project);
        abort_unless($segment->project_id === $project->id, 404);

        $member = SegmentMember::query()->firstOrCreate([
            'segment_id' => $segment->id,
            'user_key' => $request->string('user_key')->toString(),
        ]);

        $cacheVersionService->bump($project->id);
        $auditLogger->log('SEGMENT_MEMBER_ADDED', 'SegmentMember', (string) $member->id, null, $member->toArray(), $request->user());

        return back()->with('status', 'Member added.');
    }

    public function removeMember(Project $project, Segment $segment, SegmentMember $member, AuditLogger $auditLogger, ConfigCacheVersionService $cacheVersionService)
    {
        $this->authorize('edit-project', $project);
        abort_unless($segment->project_id === $project->id && $member->segment_id === $segment->id, 404);
        $before = $member->toArray();
        $id = (string) $member->id;
        $member->delete();

        $cacheVersionService->bump($project->id);
        $auditLogger->log('SEGMENT_MEMBER_REMOVED', 'SegmentMember', $id, $before, null, request()->user());

        return back()->with('status', 'Member removed.');
    }
}
