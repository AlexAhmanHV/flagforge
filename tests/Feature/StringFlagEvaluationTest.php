<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\FeatureFlag;
use App\Models\FlagRule;
use App\Models\FlagSegmentRule;
use App\Models\FlagTarget;
use App\Models\FlagVariant;
use App\Models\Project;
use App\Models\Segment;
use App\Models\SegmentMember;
use App\Support\ApiKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StringFlagEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private function setUpProject(): array
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'prod', 'name' => 'Production']);
        $plainApiKey = ApiKeyGenerator::generatePlaintext();
        ApiKey::query()->create([
            'project_id' => $project->id,
            'name' => 'test',
            'prefix' => ApiKeyGenerator::prefix($plainApiKey),
            'key_hash' => ApiKeyGenerator::hash($plainApiKey),
        ]);

        return [$project, $environment, $plainApiKey];
    }

    public function test_evaluate_returns_a_variant_string_when_rollout_matches(): void
    {
        [$project, $environment, $apiKey] = $this->setUpProject();
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => true,
            'rollout_percentage' => 0,
            'salt' => 'salt-1',
            'default_value' => 'stripe',
        ]);
        FlagVariant::query()->create(['flag_id' => $flag->id, 'environment_id' => $environment->id, 'is_published' => true, 'value' => 'stripe', 'weight' => 100, 'sort_order' => 0]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['payment_provider'],
        ], ['X-API-Key' => $apiKey]);

        $response->assertJsonPath('results.payment_provider.value', 'stripe');
        $this->assertStringStartsWith('ROLLOUT_VARIANT:', $response->json('results.payment_provider.reason'));
    }

    public function test_evaluate_returns_default_value_when_disabled(): void
    {
        [$project, $environment, $apiKey] = $this->setUpProject();
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => false,
            'rollout_percentage' => 0,
            'salt' => 'salt-1',
            'default_value' => 'stripe',
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'user-1'],
            'flags' => ['payment_provider'],
        ], ['X-API-Key' => $apiKey]);

        $response->assertJsonPath('results.payment_provider.value', 'stripe');
        $response->assertJsonPath('results.payment_provider.reason', 'DISABLED');
    }

    public function test_a_target_overrides_the_rollout_with_a_specific_variant(): void
    {
        [$project, $environment, $apiKey] = $this->setUpProject();
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => true,
            'rollout_percentage' => 0,
            'salt' => 'salt-1',
            'default_value' => 'stripe',
        ]);
        FlagVariant::query()->create(['flag_id' => $flag->id, 'environment_id' => $environment->id, 'is_published' => true, 'value' => 'stripe', 'weight' => 100, 'sort_order' => 0]);
        FlagTarget::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'user_key' => 'vip-user',
            'value' => null,
            'string_value' => 'klarna',
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'vip-user'],
            'flags' => ['payment_provider'],
        ], ['X-API-Key' => $apiKey]);

        $response->assertJsonPath('results.payment_provider.value', 'klarna');
        $response->assertJsonPath('results.payment_provider.reason', 'TARGET');
    }

    public function test_a_segment_rule_overrides_the_rollout_with_a_specific_variant(): void
    {
        [$project, $environment, $apiKey] = $this->setUpProject();
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => true,
            'rollout_percentage' => 0,
            'salt' => 'salt-1',
            'default_value' => 'stripe',
        ]);
        $segment = Segment::query()->create(['project_id' => $project->id, 'name' => 'beta-testers']);
        SegmentMember::query()->create(['segment_id' => $segment->id, 'user_key' => 'beta-user']);
        FlagSegmentRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'segment_id' => $segment->id,
            'value' => null,
            'string_value' => 'swish',
            'priority' => 10,
        ]);

        $response = $this->postJson('/api/v1/evaluate', [
            'environment' => 'prod',
            'user' => ['key' => 'beta-user'],
            'flags' => ['payment_provider'],
        ], ['X-API-Key' => $apiKey]);

        $response->assertJsonPath('results.payment_provider.value', 'swish');
        $response->assertJsonPath('results.payment_provider.reason', 'SEGMENT:beta-testers');
    }

    public function test_weighted_variants_distribute_roughly_by_weight(): void
    {
        // Exercises the evaluation service directly (bypassing HTTP/throttle)
        // since this test needs hundreds of samples to check the weighted
        // split, far more than the evaluate endpoint's rate limit allows.
        [$project, $environment] = $this->setUpProject();
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);
        FlagRule::query()->create([
            'flag_id' => $flag->id,
            'environment_id' => $environment->id,
            'is_published' => true,
            'enabled' => true,
            'rollout_percentage' => 0,
            'salt' => 'fixed-salt',
            'default_value' => 'stripe',
        ]);
        FlagVariant::query()->create(['flag_id' => $flag->id, 'environment_id' => $environment->id, 'is_published' => true, 'value' => 'stripe', 'weight' => 70, 'sort_order' => 0]);
        FlagVariant::query()->create(['flag_id' => $flag->id, 'environment_id' => $environment->id, 'is_published' => true, 'value' => 'klarna', 'weight' => 30, 'sort_order' => 1]);

        $service = app(\App\Services\FlagEvaluationService::class);
        $counts = ['stripe' => 0, 'klarna' => 0];
        for ($i = 0; $i < 500; $i++) {
            $result = $service->evaluateMany($project, $environment, ['payment_provider'], "user-{$i}", [], 'published');
            $value = $result['payment_provider']['value'];
            $counts[$value] = ($counts[$value] ?? 0) + 1;
        }

        // Deterministic hashing over 500 keys should land close to the 70/30 split.
        $this->assertEqualsWithDelta(350, $counts['stripe'], 60);
        $this->assertEqualsWithDelta(150, $counts['klarna'], 60);
    }
}
