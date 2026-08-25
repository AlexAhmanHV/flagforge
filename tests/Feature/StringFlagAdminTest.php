<?php

namespace Tests\Feature;

use App\Models\FeatureFlag;
use App\Models\FlagVariant;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Segment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StringFlagAdminTest extends TestCase
{
    use RefreshDatabase;

    private function actingEditor(Project $project): User
    {
        $user = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'EDITOR']);

        return $user;
    }

    public function test_can_create_a_string_flag(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        $editor = $this->actingEditor($project);

        $this->actingAs($editor)
            ->post(route('admin.flags.store', $project), ['key' => 'payment_provider', 'type' => 'STRING'])
            ->assertRedirect();

        $flag = FeatureFlag::query()->where('project_id', $project->id)->where('key', 'payment_provider')->firstOrFail();
        $this->assertSame('STRING', $flag->type);
    }

    public function test_can_add_and_remove_a_variant(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        $editor = $this->actingEditor($project);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);

        $this->actingAs($editor)
            ->post(route('admin.variants.store', [$project, $flag]), [
                'environment_id' => $environment->id,
                'value' => 'stripe',
                'weight' => 70,
            ])
            ->assertRedirect();

        $variant = FlagVariant::query()->where('flag_id', $flag->id)->where('is_published', false)->firstOrFail();
        $this->assertSame('stripe', $variant->value);
        $this->assertSame(70, $variant->weight);

        $this->actingAs($editor)
            ->delete(route('admin.variants.destroy', [$project, $flag, $variant]))
            ->assertRedirect();

        $this->assertDatabaseMissing('flag_variants', ['id' => $variant->id]);
    }

    public function test_cannot_add_a_variant_to_a_boolean_flag(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        $editor = $this->actingEditor($project);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'new_checkout', 'type' => 'BOOLEAN']);

        $this->actingAs($editor)
            ->post(route('admin.variants.store', [$project, $flag]), [
                'environment_id' => $environment->id,
                'value' => 'stripe',
                'weight' => 70,
            ])
            ->assertNotFound();
    }

    public function test_target_form_requires_string_value_for_string_flags(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        $editor = $this->actingEditor($project);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);

        $this->actingAs($editor)
            ->post(route('admin.targets.store', [$project, $flag]), [
                'environment_id' => $environment->id,
                'user_key' => 'vip-user',
                'value' => '1',
            ])
            ->assertSessionHasErrors(['value', 'string_value']);

        $this->actingAs($editor)
            ->post(route('admin.targets.store', [$project, $flag]), [
                'environment_id' => $environment->id,
                'user_key' => 'vip-user',
                'string_value' => 'klarna',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('flag_targets', [
            'flag_id' => $flag->id,
            'user_key' => 'vip-user',
            'string_value' => 'klarna',
        ]);
    }

    public function test_segment_rule_form_requires_string_value_for_string_flags(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        $segment = Segment::query()->create(['project_id' => $project->id, 'name' => 'beta-testers']);
        $editor = $this->actingEditor($project);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);

        $this->actingAs($editor)
            ->post(route('admin.segment-rules.store', [$project, $flag]), [
                'environment_id' => $environment->id,
                'segment_id' => $segment->id,
                'string_value' => 'swish',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('flag_segment_rules', [
            'flag_id' => $flag->id,
            'segment_id' => $segment->id,
            'string_value' => 'swish',
        ]);
    }

    public function test_publishing_carries_variants_and_default_value_to_published(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        \App\Models\EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 1, 'published_version' => 1]);
        $admin = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $admin->id, 'role' => 'ADMIN']);
        $flag = FeatureFlag::query()->create(['project_id' => $project->id, 'key' => 'payment_provider', 'type' => 'STRING']);
        $flag->rules()->create([
            'environment_id' => $environment->id,
            'is_published' => false,
            'enabled' => true,
            'rollout_percentage' => 0,
            'salt' => 'salt',
            'default_value' => 'stripe',
        ]);
        FlagVariant::query()->create(['flag_id' => $flag->id, 'environment_id' => $environment->id, 'is_published' => false, 'value' => 'stripe', 'weight' => 100, 'sort_order' => 0]);

        $this->actingAs($admin)
            ->post(route('admin.environments.publish', [$project, $environment]))
            ->assertRedirect();

        $this->assertDatabaseHas('flag_rules', [
            'flag_id' => $flag->id,
            'is_published' => true,
            'default_value' => 'stripe',
        ]);
        $this->assertDatabaseHas('flag_variants', [
            'flag_id' => $flag->id,
            'is_published' => true,
            'value' => 'stripe',
            'weight' => 100,
        ]);
    }
}
