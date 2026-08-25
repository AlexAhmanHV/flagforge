<?php

use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\EnvironmentDiffController;
use App\Http\Controllers\Admin\EnvironmentPolicyController;
use App\Http\Controllers\Admin\EnvironmentReleaseController;
use App\Http\Controllers\Admin\FeatureFlagController;
use App\Http\Controllers\Admin\FlagRuleController;
use App\Http\Controllers\Admin\FlagSegmentRuleController;
use App\Http\Controllers\Admin\FlagTargetController;
use App\Http\Controllers\Admin\FlagVariantController;
use App\Http\Controllers\Admin\ObservabilityController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ProjectMembershipController;
use App\Http\Controllers\Admin\SegmentController;
use App\Http\Controllers\Admin\TestEvaluationController;
use App\Http\Controllers\Admin\WebhookEndpointController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/status', StatusController::class)->name('status');

Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');

Route::get('/dashboard', HomeController::class)->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

        Route::get('/projects/{project}/flags', [FeatureFlagController::class, 'index'])->name('flags.index');
        Route::post('/projects/{project}/flags', [FeatureFlagController::class, 'store'])->name('flags.store');
        Route::get('/projects/{project}/flags/{flag}', [FeatureFlagController::class, 'show'])->name('flags.show');
        Route::patch('/projects/{project}/flags/{flag}', [FeatureFlagController::class, 'update'])->name('flags.update');

        Route::patch('/projects/{project}/flags/{flag}/rules/{rule}', [FlagRuleController::class, 'update'])->name('rules.update');
        Route::post('/projects/{project}/flags/{flag}/rules/{rule}/regenerate-salt', [FlagRuleController::class, 'regenerateSalt'])->name('rules.regenerate-salt');

        Route::post('/projects/{project}/flags/{flag}/targets', [FlagTargetController::class, 'store'])->name('targets.store');
        Route::delete('/projects/{project}/flags/{flag}/targets/{target}', [FlagTargetController::class, 'destroy'])->name('targets.destroy');

        Route::post('/projects/{project}/flags/{flag}/segment-rules', [FlagSegmentRuleController::class, 'store'])->name('segment-rules.store');
        Route::delete('/projects/{project}/flags/{flag}/segment-rules/{segmentRule}', [FlagSegmentRuleController::class, 'destroy'])->name('segment-rules.destroy');

        Route::post('/projects/{project}/flags/{flag}/variants', [FlagVariantController::class, 'store'])->name('variants.store');
        Route::delete('/projects/{project}/flags/{flag}/variants/{variant}', [FlagVariantController::class, 'destroy'])->name('variants.destroy');

        Route::get('/projects/{project}/segments', [SegmentController::class, 'index'])->name('segments.index');
        Route::post('/projects/{project}/segments', [SegmentController::class, 'store'])->name('segments.store');
        Route::get('/projects/{project}/segments/{segment}', [SegmentController::class, 'show'])->name('segments.show');
        Route::post('/projects/{project}/segments/{segment}/members', [SegmentController::class, 'addMember'])->name('segments.members.store');
        Route::delete('/projects/{project}/segments/{segment}/members/{member}', [SegmentController::class, 'removeMember'])->name('segments.members.destroy');

        Route::get('/projects/{project}/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
        Route::post('/projects/{project}/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
        Route::post('/projects/{project}/api-keys/{apiKey}/revoke', [ApiKeyController::class, 'revoke'])->name('api-keys.revoke');

        Route::post('/projects/{project}/test-evaluate', TestEvaluationController::class)->name('projects.test-evaluate');
        Route::get('/projects/{project}/environments/{environment}/diff', [EnvironmentDiffController::class, 'show'])->name('environments.diff');
        Route::post('/projects/{project}/environments/{environment}/request-publish', [EnvironmentReleaseController::class, 'requestPublish'])->name('environments.request-publish');
        Route::post('/projects/{project}/environments/{environment}/policy', [EnvironmentPolicyController::class, 'upsert'])->name('environments.policy.upsert');
        Route::post('/projects/{project}/environments/{environment}/publish-requests/{publishRequest}/approve', [EnvironmentReleaseController::class, 'approve'])->name('publish-requests.approve');
        Route::post('/projects/{project}/environments/{environment}/publish-requests/{publishRequest}/reject', [EnvironmentReleaseController::class, 'reject'])->name('publish-requests.reject');
        Route::post('/projects/{project}/environments/{environment}/publish', [EnvironmentReleaseController::class, 'publish'])->name('environments.publish');
        Route::post('/projects/{project}/environments/{environment}/snapshots/{snapshot}/rollback', [EnvironmentReleaseController::class, 'rollback'])->name('environments.rollback');

        Route::get('/projects/{project}/webhooks', [WebhookEndpointController::class, 'index'])->name('webhooks.index');
        Route::post('/projects/{project}/webhooks', [WebhookEndpointController::class, 'store'])->name('webhooks.store');
        Route::delete('/projects/{project}/webhooks/{webhookEndpoint}', [WebhookEndpointController::class, 'destroy'])->name('webhooks.destroy');

        Route::get('/projects/{project}/members', [ProjectMembershipController::class, 'index'])->name('members.index');
        Route::post('/projects/{project}/members', [ProjectMembershipController::class, 'store'])->name('members.store');
        Route::patch('/projects/{project}/members/{membership}', [ProjectMembershipController::class, 'updateRole'])->name('members.update-role');
        Route::delete('/projects/{project}/members/{membership}', [ProjectMembershipController::class, 'destroy'])->name('members.destroy');
        Route::delete('/projects/{project}/invitations/{invitation}', [ProjectMembershipController::class, 'destroyInvitation'])->name('members.invitations.destroy');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit.export');
        Route::get('/observability', [ObservabilityController::class, 'index'])->name('observability.index');
    });
});

require __DIR__.'/auth.php';
