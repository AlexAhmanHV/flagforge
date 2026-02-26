<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EvaluationTelemetryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ObservabilityController extends Controller
{
    public function index(EvaluationTelemetryService $telemetry)
    {
        $this->authorize('view-admin');

        return view('admin.observability.index', [
            'metrics' => $telemetry->snapshot(),
            'queueBacklog' => Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : null,
            'failedJobs' => Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : null,
        ]);
    }
}
