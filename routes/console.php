<?php

use App\Models\AuditLog;
use App\Models\Environment;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ConfigCacheVersionService;
use App\Services\EnvironmentReleaseEventLogger;
use App\Services\EnvironmentReleaseService;
use App\Services\FlagEvaluationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('flagforge:release:run-scheduled', function (
    EnvironmentReleaseService $releaseService,
    ConfigCacheVersionService $cacheVersionService,
    AuditLogger $auditLogger,
    EnvironmentReleaseEventLogger $eventLogger
): int {
    $lock = Cache::lock('flagforge:release:run-scheduled', 55);
    if (! $lock->get()) {
        $this->warn('Another scheduled release worker is currently running.');

        return self::SUCCESS;
    }

    try {
        $systemUser = User::query()->where('email', 'admin@flagforge.local')->first();
        $processed = 0;
        $failed = 0;

        $releaseService->dueScheduledRequestsQuery()
            ->with(['project', 'environment'])
            ->chunkById(50, function ($requests) use ($releaseService, $cacheVersionService, $systemUser, $auditLogger, $eventLogger, &$processed, &$failed): void {
                foreach ($requests as $publishRequest) {
                    $publisher = $publishRequest->reviewedBy ?: $publishRequest->requestedBy ?: $systemUser;
                    if (! $publisher) {
                        $failed++;

                        continue;
                    }

                    try {
                        $release = $releaseService->publish($publishRequest->environment, $publisher);
                        $releaseService->markPublishedRequest($publishRequest, $publisher);
                        $cacheVersionService->bump($publishRequest->project_id, $publishRequest->environment_id);
                        $auditLogger->log(
                            'PUBLISH_EXECUTED_SCHEDULED',
                            'EnvironmentPublishRequest',
                            (string) $publishRequest->id,
                            null,
                            [
                                'environment' => $publishRequest->environment->key,
                                'published_version' => $release->published_version,
                                'scheduled_for' => optional($publishRequest->scheduled_for)->toIso8601String(),
                            ],
                            $publisher
                        );
                        $eventLogger->log(
                            $publishRequest->environment,
                            'PUBLISH_EXECUTED_SCHEDULED',
                            $publisher,
                            $publishRequest,
                            null,
                            ['published_version' => $release->published_version]
                        );
                        $processed++;
                    } catch (\Throwable $e) {
                        report($e);
                        $auditLogger->log(
                            'PUBLISH_SCHEDULED_FAILED',
                            'EnvironmentPublishRequest',
                            (string) $publishRequest->id,
                            null,
                            ['error' => $e->getMessage()],
                            $publisher
                        );
                        $eventLogger->log(
                            $publishRequest->environment,
                            'PUBLISH_SCHEDULED_FAILED',
                            $publisher,
                            $publishRequest,
                            null,
                            ['error' => $e->getMessage()]
                        );
                        $failed++;
                    }
                }
            });

        $this->info("Scheduled publish done. processed={$processed}, failed={$failed}");
    } finally {
        optional($lock)->release();
    }

    return self::SUCCESS;
})->purpose('Publishes scheduled approved releases that are due.');

Artisan::command('flagforge:cache:warm {--project=} {--environment=} {--stage=*}', function (FlagEvaluationService $evaluationService): int {
    $projectFilter = $this->option('project');
    $environmentFilter = $this->option('environment');
    $stages = collect($this->option('stage'))
        ->filter(fn ($stage) => in_array($stage, ['published', 'draft'], true))
        ->values();
    if ($stages->isEmpty()) {
        $stages = collect(['published', 'draft']);
    }

    $projects = Project::query()
        ->when($projectFilter, fn ($query) => $query->where('name', $projectFilter))
        ->with('environments')
        ->get();
    $count = 0;

    foreach ($projects as $project) {
        foreach ($project->environments as $environment) {
            if ($environmentFilter && $environment->key !== $environmentFilter) {
                continue;
            }

            foreach ($stages as $stage) {
                $evaluationService->compiledConfig($project, $environment, $stage);
                $count++;
                $this->line("Warmed {$project->name}/{$environment->key} ({$stage})");
            }
        }
    }

    $this->info("Warmup complete. Compiled entries={$count}");

    return self::SUCCESS;
})->purpose('Warm compiled flag config cache for projects/environments.');

Artisan::command('flagforge:benchmark:evaluate {--project=storefront} {--environment=prod} {--iterations=300} {--flags=*}', function (FlagEvaluationService $evaluationService): int {
    $project = Project::query()->where('name', $this->option('project'))->first();
    if (! $project) {
        $this->error('Project not found.');

        return self::FAILURE;
    }

    $environment = Environment::query()
        ->where('project_id', $project->id)
        ->where('key', $this->option('environment'))
        ->first();
    if (! $environment) {
        $this->error('Environment not found for project.');

        return self::FAILURE;
    }

    $flags = collect($this->option('flags'))->filter()->values()->all();
    if ($flags === []) {
        $flags = $project->flags()->limit(10)->pluck('key')->all();
    }
    if ($flags === []) {
        $this->error('No flags available to benchmark.');

        return self::FAILURE;
    }

    $iterations = max(1, (int) $this->option('iterations'));
    $samples = [];
    for ($i = 0; $i < $iterations; $i++) {
        $start = hrtime(true);
        $evaluationService->evaluateMany($project, $environment, $flags, 'bench-user-'.$i, [], 'published');
        $elapsedMs = (hrtime(true) - $start) / 1_000_000;
        $samples[] = $elapsedMs;
    }

    sort($samples);
    $p95Index = (int) floor(($iterations - 1) * 0.95);
    $p95 = round($samples[$p95Index], 2);
    $avg = round(array_sum($samples) / count($samples), 2);
    $max = round(max($samples), 2);
    $target = (float) config('flagforge.performance.evaluate_p95_slo_ms', 50);

    $this->table(
        ['metric', 'value'],
        [
            ['iterations', (string) $iterations],
            ['flags_per_eval', (string) count($flags)],
            ['avg_ms', (string) $avg],
            ['p95_ms', (string) $p95],
            ['max_ms', (string) $max],
            ['slo_target_ms', (string) $target],
            ['slo_status', $p95 <= $target ? 'PASS' : 'FAIL'],
        ]
    );

    Cache::put('ff:status:benchmark', [
        'iterations' => $iterations,
        'flags_per_eval' => count($flags),
        'avg_ms' => $avg,
        'p95_ms' => $p95,
        'max_ms' => $max,
        'slo_target_ms' => $target,
        'slo_status' => $p95 <= $target ? 'PASS' : 'FAIL',
        'ran_at' => now()->toIso8601String(),
    ], now()->addDays(2));

    return $p95 <= $target ? self::SUCCESS : self::FAILURE;
})->purpose('Run local evaluate benchmark and verify p95 SLO (< 50ms).');

Artisan::command('flagforge:audit:prune {--days=}', function (): int {
    $retentionDays = (int) ($this->option('days') ?: config('flagforge.audit.retention_days', 180));
    $cutoff = now()->subDays(max(1, $retentionDays));
    $deleted = AuditLog::query()->where('created_at', '<', $cutoff)->delete();
    $this->info("Deleted {$deleted} audit logs older than {$retentionDays} days.");

    return self::SUCCESS;
})->purpose('Delete audit logs older than configured retention window.');

Artisan::command('flagforge:audit:verify-chain', function (): int {
    $previous = null;
    $processed = 0;
    $invalid = 0;

    AuditLog::query()->orderBy('id')->chunkById(500, function ($logs) use (&$previous, &$processed, &$invalid): void {
        foreach ($logs as $log) {
            $payload = AuditLogger::canonicalPayload([
                'actor_user_id' => $log->actor_user_id,
                'action' => $log->action,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'before' => $log->before,
                'after' => $log->after,
                'created_at' => optional($log->created_at)->toIso8601String(),
            ]);
            $expected = hash('sha256', ($previous ?: 'GENESIS').'|'.$payload);

            if ($log->previous_checksum !== $previous || $log->checksum !== $expected) {
                $this->error("Audit chain mismatch at log id={$log->id}");
                $invalid++;
            }

            $previous = $log->checksum;
            $processed++;
        }
    });

    $this->info("Audit chain verification complete. processed={$processed}, invalid={$invalid}");

    Cache::put('ff:status:audit_chain', [
        'processed' => $processed,
        'invalid' => $invalid,
        'status' => $invalid === 0 ? 'VERIFIED' : 'BROKEN',
        'ran_at' => now()->toIso8601String(),
    ], now()->addDays(2));

    return $invalid === 0 ? self::SUCCESS : self::FAILURE;
})->purpose('Verify immutable checksum chain for audit logs.');

Schedule::command('flagforge:release:run-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('flagforge:cache:warm --stage=published')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('flagforge:audit:prune')->dailyAt('02:15')->withoutOverlapping();
Schedule::command('flagforge:audit:verify-chain')->hourly()->withoutOverlapping();
Schedule::command('flagforge:benchmark:evaluate')->hourly()->withoutOverlapping();

// Render's free tier has no persistent worker process, so queued jobs
// (webhook delivery, invitation/notification emails) would otherwise sit
// in the jobs table forever. Drain the queue on every scheduler tick
// instead, bounded well under the 1-minute tick interval.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
