<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\WebhookEndpoint;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class WebhookEndpointController extends Controller
{
    public function index(Project $project)
    {
        $this->authorize('view-project', $project);

        return view('admin.webhooks.index', [
            'project' => $project,
            'endpoints' => $project->webhookEndpoints()->with(['deliveries' => fn ($query) => $query->latest()->limit(5)])->latest()->get(),
            'newSecret' => session('new_webhook_secret'),
        ]);
    }

    public function store(Project $project, Request $request, AuditLogger $auditLogger)
    {
        $this->authorize('manage-project', $project);

        $data = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
        ]);

        $secret = bin2hex(random_bytes(24));
        $endpoint = $project->webhookEndpoints()->create([
            'url' => $data['url'],
            'secret' => $secret,
        ]);

        $auditLogger->log('WEBHOOK_CREATED', 'WebhookEndpoint', (string) $endpoint->id, null, ['url' => $endpoint->url], $request->user());

        return redirect()
            ->route('admin.webhooks.index', $project)
            ->with('new_webhook_secret', $secret)
            ->with('status', 'Webhook endpoint created. The signing secret is shown only once.');
    }

    public function destroy(Project $project, WebhookEndpoint $webhookEndpoint, AuditLogger $auditLogger, Request $request)
    {
        $this->authorize('manage-project', $project);
        abort_unless($webhookEndpoint->project_id === $project->id, 404);

        $auditLogger->log('WEBHOOK_DELETED', 'WebhookEndpoint', (string) $webhookEndpoint->id, ['url' => $webhookEndpoint->url], null, $request->user());
        $webhookEndpoint->delete();

        return back()->with('status', 'Webhook endpoint removed.');
    }
}
