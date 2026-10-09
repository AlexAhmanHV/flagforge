<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DesignComponentsTest extends TestCase
{
    public function test_page_header_renders_breadcrumbs_title_and_actions(): void
    {
        $html = Blade::render(
            '<x-page-header title="Flags" description="All flags" :breadcrumbs="$crumbs"><x-slot:actions><a href="#">New</a></x-slot:actions></x-page-header>',
            ['crumbs' => ['Projects' => '/admin/projects', 'storefront' => null]]
        );

        $this->assertStringContainsString('<h1 class="page-title">Flags</h1>', $html);
        $this->assertStringContainsString('<a href="/admin/projects">Projects</a>', $html);
        $this->assertStringContainsString('aria-current="page">storefront</span>', $html);
        $this->assertStringContainsString('All flags', $html);
        $this->assertStringContainsString('<a href="#">New</a>', $html);
    }

    public function test_card_with_title_actions_and_flush_body(): void
    {
        $html = Blade::render('<x-card title="Targets" flush><x-slot:actions><button>Add</button></x-slot:actions> BODY</x-card>');

        $this->assertStringContainsString('<h2 class="card-title">Targets</h2>', $html);
        $this->assertStringContainsString('card-body card-body-flush', $html);
        $this->assertStringContainsString('<button>Add</button>', $html);
        $this->assertStringContainsString('BODY', $html);
    }

    public function test_badge_empty_state_and_code_block(): void
    {
        $this->assertStringContainsString('class="badge badge-critical"', Blade::render('<x-badge variant="critical">CRITICAL</x-badge>'));

        $empty = Blade::render('<x-empty-state text="No flags yet." image="/images/empty-projects.webp" />');
        $this->assertStringContainsString('No flags yet.', $empty);
        $this->assertStringContainsString('src="/images/empty-projects.webp"', $empty);
        $this->assertStringContainsString('loading="lazy"', $empty);

        $code = Blade::render('<x-code-block summary="Published rules" :data="$d" />', ['d' => ['env' => 'prod', 'rollout' => 25]]);
        $this->assertStringContainsString('<details class="code-block">', $code);
        $this->assertStringContainsString('<summary>Published rules</summary>', $code);
        $this->assertStringContainsString('&quot;rollout&quot;: 25', $code);
    }
}
