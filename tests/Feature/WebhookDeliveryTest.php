<?php

namespace Tests\Feature;

use App\Models\EnvironmentRelease;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_remove_a_webhook_endpoint(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);
        $admin = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $admin->id, 'role' => 'ADMIN']);

        $this->actingAs($admin)
            ->post(route('admin.webhooks.store', $project), ['url' => 'https://example.com/hooks/flagforge'])
            ->assertRedirect(route('admin.webhooks.index', $project));

        $endpoint = WebhookEndpoint::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame('https://example.com/hooks/flagforge', $endpoint->url);
        $this->assertNotEmpty($endpoint->secret);

        $this->actingAs($admin)
            ->delete(route('admin.webhooks.destroy', [$project, $endpoint]))
            ->assertRedirect();

        $this->assertDatabaseMissing('webhook_endpoints', ['id' => $endpoint->id]);
    }

    public function test_publishing_a_non_prod_environment_delivers_a_signed_webhook(): void
    {
        Http::fake(['example.com/*' => Http::response('ok', 200)]);

        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 2, 'published_version' => 1]);
        $endpoint = $project->webhookEndpoints()->create(['url' => 'https://example.com/hooks/flagforge', 'secret' => 'test-secret']);

        $admin = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $admin->id, 'role' => 'ADMIN']);

        $this->actingAs($admin)
            ->post(route('admin.environments.publish', [$project, $environment]))
            ->assertRedirect();

        Http::assertSent(function ($request) use ($endpoint) {
            $body = $request->body();
            $expectedSignature = 'sha256='.hash_hmac('sha256', $body, $endpoint->secret);

            return $request->url() === $endpoint->url
                && $request->header('X-FlagForge-Event')[0] === 'environment.published'
                && $request->header('X-FlagForge-Signature')[0] === $expectedSignature
                && json_decode($body, true)['version'] === 2;
        });

        $this->assertSame(1, WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint->id)->count());
    }

    public function test_disabled_endpoints_do_not_receive_deliveries(): void
    {
        Http::fake();

        $project = Project::query()->create(['name' => 'storefront']);
        $environment = $project->environments()->create(['key' => 'dev', 'name' => 'Development']);
        EnvironmentRelease::query()->create(['environment_id' => $environment->id, 'draft_version' => 2, 'published_version' => 1]);
        $project->webhookEndpoints()->create(['url' => 'https://example.com/hooks/flagforge', 'secret' => 'test-secret', 'enabled' => false]);

        $admin = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $admin->id, 'role' => 'ADMIN']);

        $this->actingAs($admin)
            ->post(route('admin.environments.publish', [$project, $environment]))
            ->assertRedirect();

        Http::assertNothingSent();
    }
}
