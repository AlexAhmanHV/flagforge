<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

// Render's free tier has no persistent process to run Laravel's own minute-by-
// minute scheduler, so the schedule (release publishing, cache warmup, audit
// pruning) never fires on its own. An external pinger (e.g. cron-job.org)
// hits this endpoint on a schedule instead, which just runs `schedule:run`
// exactly like a real system cron would.
class ScheduleTickController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = config('flagforge.cron_secret');
        if ($expected && $request->bearerToken() !== $expected) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        Artisan::call('schedule:run');

        return response()->json(['ok' => true, 'output' => Artisan::output()]);
    }
}
