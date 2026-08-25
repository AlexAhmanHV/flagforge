<?php

use App\Http\Controllers\Api\V1\ConfigController;
use App\Http\Controllers\Api\V1\EvaluateController;
use App\Http\Controllers\Internal\ScheduleTickController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['api.key'])
    ->group(function (): void {
        Route::post('/evaluate', EvaluateController::class)->middleware('throttle:evaluate');
        Route::get('/config', ConfigController::class)->middleware('throttle:evaluate');
    });

Route::post('/internal/schedule-tick', ScheduleTickController::class);
