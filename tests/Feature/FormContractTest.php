<?php

namespace Tests\Feature;

use App\Models\FeatureFlag;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\FlagForgeSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards the redesign: every admin page must keep exactly the same forms
 * (method, action, field names). Presentation may change freely.
 * Regenerate the fixture only with UPDATE_FORM_CONTRACT=1 (Task 1).
 */
class FormContractTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE = 'tests/fixtures/form-contract.json';

    public function test_admin_forms_match_the_recorded_contract(): void
    {
        $this->seed(FlagForgeSeeder::class);
        $admin = User::query()->where('email', 'admin@flagforge.local')->firstOrFail();
        $project = Project::query()->where('name', 'storefront')->firstOrFail();

        // A STRING flag so the Variants section renders too.
        $this->actingAs($admin)->post(route('admin.flags.store', $project), ['key' => 'payment_provider', 'type' => 'STRING']);
        $stringFlag = FeatureFlag::query()->where('key', 'payment_provider')->firstOrFail();
        $boolFlag = FeatureFlag::query()->where('project_id', $project->id)->where('type', 'BOOLEAN')->orderBy('id')->firstOrFail();
        $segment = $project->segments()->orderBy('id')->firstOrFail();
        $environment = $project->environments()->orderBy('id')->firstOrFail();

        $pages = [
            'projects.index' => route('admin.projects.index'),
            'projects.show' => route('admin.projects.show', $project),
            'flags.index' => route('admin.flags.index', $project),
            'flags.show.boolean' => route('admin.flags.show', [$project, $boolFlag]),
            'flags.show.string' => route('admin.flags.show', [$project, $stringFlag]),
            'segments.index' => route('admin.segments.index', $project),
            'segments.show' => route('admin.segments.show', [$project, $segment]),
            'api-keys.index' => route('admin.api-keys.index', $project),
            'webhooks.index' => route('admin.webhooks.index', $project),
            'members.index' => route('admin.members.index', $project),
            'environments.diff' => route('admin.environments.diff', [$project, $environment]),
            'audit.index' => route('admin.audit.index'),
            'observability.index' => route('admin.observability.index'),
            'profile.edit' => route('profile.edit'),
        ];

        $contract = [];
        foreach ($pages as $name => $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertOk();
            $contract[$name] = $this->formsIn($response->getContent());
        }

        $path = base_path(self::FIXTURE);
        if (getenv('UPDATE_FORM_CONTRACT') === '1') {
            file_put_contents($path, json_encode($contract, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
            $this->markTestSkipped('Form contract fixture written.');
        }

        $this->assertFileExists($path);
        $this->assertSame(json_decode(file_get_contents($path), true), $contract);
    }

    /** @return list<array{method:string, action:string, fields:list<string>}> sorted for stable comparison */
    private function formsIn(string $html): array
    {
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $xpath = new DOMXPath($doc);

        $forms = [];
        foreach ($xpath->query('//form') as $form) {
            $method = strtoupper($form->getAttribute('method') ?: 'GET');
            $override = $xpath->query('.//input[@name="_method"]', $form)->item(0);
            if ($override) {
                $method = strtoupper($override->getAttribute('value'));
            }
            $fields = [];
            foreach ($xpath->query('.//input[@name] | .//select[@name] | .//textarea[@name]', $form) as $field) {
                $name = $field->getAttribute('name');
                if (! in_array($name, ['_token', '_method'], true)) {
                    $fields[] = $name;
                }
            }
            sort($fields);
            $forms[] = [
                'method' => $method,
                'action' => parse_url($form->getAttribute('action'), PHP_URL_PATH) ?? '',
                'fields' => array_values(array_unique($fields)),
            ];
        }
        usort($forms, fn ($a, $b) => [$a['action'], $a['method'], implode(',', $a['fields'])] <=> [$b['action'], $b['method'], implode(',', $b['fields'])]);

        return $forms;
    }
}
