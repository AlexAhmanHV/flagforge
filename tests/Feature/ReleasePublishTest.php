<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\EnvironmentRelease;
use App\Models\EnvironmentReleaseSnapshot;
use App\Models\EnvironmentPolicy;
use App\Models\FeatureFlag;
use App\Models\FlagRule;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Support\ApiKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReleasePublishTest extends TestCase
{
    use RefreshDatabase;

    public function test_publish_moves_draft_to_published_for_api(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 2, 'published_version' => 1]);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);

        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => false,
            'rollout_percentage' => 0,
            'salt' => 'salt-published',
        ]);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => false,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-draft',
        ]);

        $plainApiKey = ApiKeyGenerator::generatePlaintext();
        ApiKey::query()->create([
            'project_id' => $project->id,
            'name' => 'test',
            'prefix' => ApiKeyGenerator::prefix($plainApiKey),
            'key_hash' => ApiKeyGenerator::hash($plainApiKey),
        ]);

        $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['new_checkout'],
        ], ['X-API-Key' => $plainApiKey])->assertJsonPath('results.new_checkout.value', false);

        Mail::fake();
        Http::fake();
        config(['flagforge.approval.webhook_url' => 'https://webhook.example/flagforge']);

        $requester = User::factory()->create(['role' => 'VIEWER']);
        $approverOne = User::factory()->create(['role' => 'VIEWER']);
        $approverTwo = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $requester->id, 'role' => 'EDITOR']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $approverOne->id, 'role' => 'ADMIN']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $approverTwo->id, 'role' => 'ADMIN']);

        $this->actingAs($requester)
            ->post(route('admin.environments.request-publish', [$project, $environment]), ['note' => 'Ready for prod'])
            ->assertRedirect();

        $publishRequest = \App\Models\EnvironmentPublishRequest::query()->where('environment_id', $environment->id)->where('status', 'PENDING')->latest('id')->firstOrFail();

        $this->actingAs($approverOne)
            ->post(route('admin.publish-requests.approve', [$project, $environment, $publishRequest]))
            ->assertRedirect();

        $publishRequest->refresh();
        $this->assertSame('PENDING', $publishRequest->status);

        $this->actingAs($approverTwo)
            ->post(route('admin.publish-requests.approve', [$project, $environment, $publishRequest]), [
                'break_glass' => 'CONFIRM',
            ])
            ->assertRedirect();

        $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['new_checkout'],
        ], ['X-API-Key' => $plainApiKey])->assertJsonPath('results.new_checkout.value', true);

        Mail::assertQueued(\App\Mail\PublishRequestNotificationMail::class);
        Http::assertSentCount(3);
    }

    public function test_direct_prod_publish_requires_pending_request(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 1, 'published_version' => 1]);
        $admin = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $admin->id, 'role' => 'ADMIN']);

        $this->actingAs($admin)
            ->post(route('admin.environments.publish', [$project, $environment]))
            ->assertStatus(422);
    }

    public function test_requester_cannot_self_approve(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 1, 'published_version' => 1]);
        $user = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'ADMIN']);

        $this->actingAs($user)
            ->post(route('admin.environments.request-publish', [$project, $environment]))
            ->assertRedirect();
        $publishRequest = \App\Models\EnvironmentPublishRequest::query()->where('environment_id', $environment->id)->where('status', 'PENDING')->latest('id')->firstOrFail();

        $this->actingAs($user)
            ->post(route('admin.publish-requests.approve', [$project, $environment, $publishRequest]))
            ->assertStatus(422);
    }

    public function test_rollback_restores_previous_published_snapshot(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 2, 'published_version' => 2]);
        $admin = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $admin->id, 'role' => 'ADMIN']);

        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-now',
        ]);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => false,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-now',
        ]);

        $snapshot = EnvironmentReleaseSnapshot::query()->create([
            'project_id' => $project->id,
            'environment_id' => $environment->id,
            'version' => 1,
            'created_by_user_id' => $admin->id,
            'payload' => [
                'rules' => [[
                    'flag_id' => $flag->id,
                    'enabled' => false,
                    'rollout_percentage' => 0,
                    'salt' => 'salt-old',
                    'conditions' => null,
                    'updated_by_user_id' => $admin->id,
                ]],
                'targets' => [],
                'segment_rules' => [],
            ],
        ]);

        $plainApiKey = ApiKeyGenerator::generatePlaintext();
        ApiKey::query()->create([
            'project_id' => $project->id,
            'name' => 'test',
            'prefix' => ApiKeyGenerator::prefix($plainApiKey),
            'key_hash' => ApiKeyGenerator::hash($plainApiKey),
        ]);

        $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['new_checkout'],
        ], ['X-API-Key' => $plainApiKey])->assertJsonPath('results.new_checkout.value', true);

        $this->actingAs($admin)
            ->post(route('admin.environments.rollback', [$project, $environment, $snapshot]), [
                'break_glass' => 'CONFIRM',
            ])
            ->assertRedirect();

        $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['new_checkout'],
        ], ['X-API-Key' => $plainApiKey])->assertJsonPath('results.new_checkout.value', false);
    }

    public function test_final_prod_approval_can_schedule_publish_for_later(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 2, 'published_version' => 1]);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);

        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => false,
            'rollout_percentage' => 0,
            'salt' => 'salt-published',
        ]);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => false,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-draft',
        ]);

        $requester = User::factory()->create(['role' => 'VIEWER']);
        $approverOne = User::factory()->create(['role' => 'VIEWER']);
        $approverTwo = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $requester->id, 'role' => 'EDITOR']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $approverOne->id, 'role' => 'ADMIN']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $approverTwo->id, 'role' => 'ADMIN']);

        $scheduleAt = now()->addMinutes(5)->toDateTimeString();
        $this->actingAs($requester)
            ->post(route('admin.environments.request-publish', [$project, $environment]), [
                'scheduled_for' => $scheduleAt,
            ])
            ->assertRedirect();
        $publishRequest = \App\Models\EnvironmentPublishRequest::query()->where('environment_id', $environment->id)->where('status', 'PENDING')->latest('id')->firstOrFail();

        $this->actingAs($approverOne)
            ->post(route('admin.publish-requests.approve', [$project, $environment, $publishRequest]))
            ->assertRedirect();

        $this->actingAs($approverTwo)
            ->post(route('admin.publish-requests.approve', [$project, $environment, $publishRequest]), [
                'break_glass' => 'CONFIRM',
            ])
            ->assertRedirect();

        $publishRequest->refresh();
        $this->assertSame('SCHEDULED', $publishRequest->status);
    }

    public function test_critical_changes_require_two_person_even_when_policy_is_one(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 2, 'published_version' => 1]);
        EnvironmentPolicy::query()->create([
            'project_id' => $project->id,
            'environment_id' => $environment->id,
            'required_approvals' => 1,
            'require_two_person_for_critical' => true,
            'require_break_glass' => true,
        ]);

        $flag = FeatureFlag::query()->create([
            'project_id' => $project->id,
            'key' => 'payments_guardrail',
            'type' => 'BOOLEAN',
            'is_critical' => true,
        ]);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => false,
            'rollout_percentage' => 0,
            'salt' => 'salt-published',
        ]);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => false,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-draft',
        ]);

        $requester = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $requester->id, 'role' => 'EDITOR']);

        $this->actingAs($requester)
            ->post(route('admin.environments.request-publish', [$project, $environment]))
            ->assertRedirect();

        $publishRequest = \App\Models\EnvironmentPublishRequest::query()
            ->where('environment_id', $environment->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(2, $publishRequest->required_approvals);
        $this->assertTrue((bool) $publishRequest->includes_critical_changes);
    }
}
