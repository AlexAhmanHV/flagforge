<?php

namespace App\Http\Controllers;

use App\Services\EvaluationTelemetryService;
use Illuminate\Support\Facades\Cache;

class StatusController extends Controller
{
    public function __invoke(EvaluationTelemetryService $telemetry)
    {
        return view('status', [
            'metrics' => $telemetry->snapshot(),
            'benchmark' => Cache::get('ff:status:benchmark'),
            'auditChain' => Cache::get('ff:status:audit_chain'),
        ]);
    }
}
