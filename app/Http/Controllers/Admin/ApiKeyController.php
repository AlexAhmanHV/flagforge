<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreApiKeyRequest;
use App\Models\ApiKey;
use App\Models\Project;
use App\Services\AuditLogger;
use App\Support\ApiKeyGenerator;
use Illuminate\Http\Request;

class ApiKeyController extends Controller
{
    public function index(Project $project)
    {
        $this->authorize('view-project', $project);

        return view('admin.api-keys.index', [
            'project' => $project,
            'apiKeys' => $project->apiKeys()->latest()->get(),
            'newApiKey' => session('new_api_key'),
        ]);
    }

    public function store(Project $project, StoreApiKeyRequest $request, AuditLogger $auditLogger)
    {
        $this->authorize('manage-project', $project);

        $plain = ApiKeyGenerator::generatePlaintext();
        $apiKey = $project->apiKeys()->create([
            'name' => $request->string('name')->toString(),
            'prefix' => ApiKeyGenerator::prefix($plain),
            'key_hash' => ApiKeyGenerator::hash($plain),
        ]);

        $auditLogger->log('KEY_CREATED', 'ApiKey', (string) $apiKey->id, null, $apiKey->toArray(), $request->user());

        return redirect()
            ->route('admin.api-keys.index', $project)
            ->with('new_api_key', $plain)
            ->with('status', 'API key created. It is shown only once.');
    }

    public function revoke(Project $project, ApiKey $apiKey, AuditLogger $auditLogger, Request $request)
    {
        $this->authorize('manage-project', $project);
        abort_unless($apiKey->project_id === $project->id, 404);
        $request->validate([
            'break_glass' => ['required', 'in:CONFIRM'],
        ]);
        $before = $apiKey->toArray();
        $apiKey->update(['revoked_at' => now()]);
        $auditLogger->log('KEY_REVOKED', 'ApiKey', (string) $apiKey->id, $before, $apiKey->fresh()->toArray(), $request->user());

        return back()->with('status', 'API key revoked.');
    }
}
