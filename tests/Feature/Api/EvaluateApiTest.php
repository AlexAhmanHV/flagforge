<?php

namespace Tests\Feature\Api;

use App\Models\ApiKey;
use App\Models\FeatureFlag;
use App\Models\FlagRule;
use App\Models\FlagSegmentRule;
use App\Models\FlagTarget;
use App\Models\Project;
use App\Models\Segment;
use App\Models\SegmentMember;
use App\Support\ApiKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluateApiTest extends TestCase
{
    use RefreshDatabase;

    private string $plainApiKey;

    private Project $project;

    private \App\Models\Environment $environment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = Project::query()->create(['name' => 'storefront']);
        $this->environment = $this->project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        $this->plainApiKey = ApiKeyGenerator::generatePlaintext();
        ApiKey::query()->create([
            'project_id' => $this->project->id,
            'name' => 'test',
            'prefix' => ApiKeyGenerator::prefix($this->plainApiKey),
            'key_hash' => ApiKeyGenerator::hash($this->plainApiKey),
        ]);
    }

    public function test_disabled_flag_returns_false_with_disabled_reason(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'search_v2', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'enabled' => false,
            'rollout_percentage' => 100,
            'salt' => 'salt-1',
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['search_v2'],
        ], ['X-API-Key' => $this->plainApiKey]);

        $response->assertOk()->assertJsonPath('results.search_v2.value', false)->assertJsonPath('results.search_v2.reason', 'DISABLED');
    }

    public function test_target_override_wins(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'enabled' => true,
            'rollout_percentage' => 0,
            'salt' => 'salt-2',
        ]);
        FlagTarget::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'user_key' => 'user-1',
            'value' => true,
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['new_checkout'],
        ], ['X-API-Key' => $this->plainApiKey]);

        $response->assertOk()->assertJsonPath('results.new_checkout.reason', 'TARGET')->assertJsonPath('results.new_checkout.value', true);
    }

    public function test_segment_wins_over_rollout(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-3',
        ]);
        $segment = Segment::query()->create(['project_id' => $this->project->id, 'name' => 'beta']);
        SegmentMember::query()->create(['segment_id' => $segment->id, 'user_key' => 'user-2']);
        FlagSegmentRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'segment_id' => $segment->id,
            'value' => false,
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-2'],
            'flags' => ['new_checkout'],
        ], ['X-API-Key' => $this->plainApiKey]);

        $response->assertOk()->assertJsonPath('results.new_checkout.reason', 'SEGMENT:beta')->assertJsonPath('results.new_checkout.value', false);
    }

    public function test_rollout_hashing_is_stable_for_same_user_key(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'enabled' => true,
            'rollout_percentage' => 25,
            'salt' => 'same-salt',
        ]);

        $payload = [
            'environment' => 'prod',
            'user' => ['key' => 'consistent-user'],
            'flags' => ['new_checkout'],
        ];

        $first = $this->postJson('/api/v1/evaluate', $payload, ['X-API-Key' => $this->plainApiKey])->json('results.new_checkout');
        $second = $this->postJson('/api/v1/evaluate', $payload, ['X-API-Key' => $this->plainApiKey])->json('results.new_checkout');

        $this->assertSame($first, $second);
    }

    public function test_segment_priority_is_deterministic_when_multiple_segments_match(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-priority',
        ]);
        $lowPriority = Segment::query()->create(['project_id' => $this->project->id, 'name' => 'low-priority']);
        $highPriority = Segment::query()->create(['project_id' => $this->project->id, 'name' => 'high-priority']);
        SegmentMember::query()->create(['segment_id' => $lowPriority->id, 'user_key' => 'user-prio']);
        SegmentMember::query()->create(['segment_id' => $highPriority->id, 'user_key' => 'user-prio']);
        FlagSegmentRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'segment_id' => $lowPriority->id,
            'value' => false,
            'priority' => 100,
        ]);
        FlagSegmentRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'segment_id' => $highPriority->id,
            'value' => true,
            'priority' => 10,
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-prio'],
            'flags' => ['new_checkout'],
        ], ['X-API-Key' => $this->plainApiKey]);

        $response
            ->assertOk()
            ->assertJsonPath('results.new_checkout.reason', 'SEGMENT:high-priority')
            ->assertJsonPath('results.new_checkout.value', true)
            ->assertJsonPath('meta.config_version', 1);
    }

    public function test_rate_limit_returns_429_when_limit_exceeded(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-rate',
        ]);

        $payload = [
            'environment' => 'prod',
            'user' => ['key' => 'user-rate'],
            'flags' => ['new_checkout'],
        ];

        for ($i = 0; $i < 60; $i++) {
            $this->postJson('/api/v1/evaluate', $payload, ['X-API-Key' => $this->plainApiKey])->assertOk();
        }

        $this->postJson('/api/v1/evaluate', $payload, ['X-API-Key' => $this->plainApiKey])->assertStatus(429);
    }

    public function test_conditions_are_enforced(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'geo_flag', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'is_published' => true,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-geo',
            'conditions' => ['country' => 'SE'],
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-geo', 'context' => ['country' => 'US']],
            'flags' => ['geo_flag'],
        ], ['X-API-Key' => $this->plainApiKey]);

        $response->assertOk()->assertJsonPath('results.geo_flag.reason', 'CONDITION_MISMATCH')->assertJsonPath('results.geo_flag.value', false);
    }

    public function test_api_uses_published_config_not_draft(): void
    {
        $flag = FeatureFlag::query()->create(['project_id' => $this->project->id, 'key' => 'publish_check', 'type' => 'BOOLEAN']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'is_published' => true,
            'enabled' => true,
            'rollout_percentage' => 100,
            'salt' => 'salt-pub',
        ]);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $this->environment->id,
            'is_published' => false,
            'enabled' => true,
            'rollout_percentage' => 0,
            'salt' => 'salt-draft',
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-pub'],
            'flags' => ['publish_check'],
        ], ['X-API-Key' => $this->plainApiKey]);

        $response->assertOk()->assertJsonPath('results.publish_check.value', true)->assertJsonPath('results.publish_check.reason', 'ROLLOUT_100');
    }
}
