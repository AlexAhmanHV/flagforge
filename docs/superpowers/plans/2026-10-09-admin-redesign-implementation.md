# Admin UI Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Restyle and restructure every FlagForge screen (sidebar layout, design system, per-page redesigns) without changing any behaviour.

**Architecture:** A new hand-written stylesheet `public/css/app.css` (tokens → base → layout → components → pages) plus five anonymous Blade components. The admin layout gets a sidebar and loads `app.css` after the legacy `admin.css`; pages are migrated one task at a time; the last task moves the auth/status styles over and deletes `admin.css`. A "form contract" test captures every form's method, action and field names before any markup changes, so each page task proves it changed presentation only.

**Tech Stack:** Laravel 12, Blade, plain CSS (no build step), PHPUnit (SQLite in-memory), headless Chrome for screenshots.

**Spec:** `docs/superpowers/specs/2026-10-09-admin-redesign-design.md`

## Global Constraints

- Light theme only. Brand teal `#0f766e`. Fonts: Space Grotesk (UI), IBM Plex Mono (data only: flag keys, salts, checksums, API keys, IDs).
- Behaviour must not change: routes, HTTP methods, form actions, input/select/textarea names, hidden `_method`/`_token` fields, authorization, controllers, models. `tests/Feature/FormContractTest.php` must stay green after every task.
- Copy that existing tests assert on stays verbatim (e.g. "Getting started", "Create a flag").
- No nested cards. Four button levels: `btn-primary`, `btn-secondary`, `btn-ghost`, `btn-danger`; sizes default (38px) and `btn-sm` (30px).
- JSON is never dumped open: always `<x-code-block>`.
- Relative times never wrap and carry the exact timestamp in `title`.
- No frontend build step, no new dependencies. Inline JS only for the mobile menu toggle and copy buttons.
- Work in `E:\Kodning\flagforge` on branch `redesign/admin-ui`. Run tests with `php artisan test`. Every commit message ends with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Visual checks: the controller keeps a preview server on `http://localhost:8124` (SQLite demo data, never Neon). Screenshot a logged-in page with `bash C:/Users/AlexH/AppData/Local/Temp/claude/E--Kodning/bb3cf718-8eb3-4c7e-b213-c62847ebb3d9/scratchpad/ffshot.sh <name> <path>` → writes `<scratchpad>/ffshots/<name>.png` (1280 wide); public pages likewise.

## File Structure

- Create `public/css/app.css` — the whole design system (sections: tokens, base, layout, components, pages, auth & status).
- Create `resources/views/components/{page-header,card,empty-state,badge,code-block}.blade.php`.
- Rewrite `resources/views/layouts/admin.blade.php` — sidebar layout.
- Restructure every view under `resources/views/admin/**`, `resources/views/profile/edit.blade.php`, `resources/views/auth/**`, `resources/views/status.blade.php`, `resources/views/invitations/*.blade.php`.
- Delete `public/css/admin.css` (last task).
- Tests: `tests/Feature/FormContractTest.php` + fixture `tests/fixtures/form-contract.json`, `tests/Feature/DesignComponentsTest.php`, `tests/Feature/AdminLayoutTest.php`.

---

### Task 1: Form contract safety net

**Files:**
- Create: `tests/Feature/FormContractTest.php`
- Create: `tests/fixtures/form-contract.json` (generated)

**Interfaces:**
- Produces: a test that renders every admin GET page as the seeded admin and compares each form's `method`, effective method (`_method`), action path and sorted field names to `tests/fixtures/form-contract.json`. Run with env `UPDATE_FORM_CONTRACT=1` to (re)write the fixture — only Task 1 does that.

- [ ] **Step 1: Write the test**

```php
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
```

- [ ] **Step 2: Generate the fixture from the current (pre-redesign) markup**

Run: `UPDATE_FORM_CONTRACT=1 php artisan test --filter=FormContractTest`
Expected: 1 skipped ("Form contract fixture written."). Then check `tests/fixtures/form-contract.json` exists, has all 14 page keys, and `projects.show`, `flags.show.boolean` and `flags.show.string` each list several forms (e.g. `admin/projects/1/flags/…/rules/…` with `enabled`, `rollout_percentage`-style fields — whatever the current markup has).

- [ ] **Step 3: Run it as a normal test**

Run: `php artisan test --filter=FormContractTest`
Expected: PASS. Then `php artisan test` — all pass (81 + 1).

- [ ] **Step 4: Commit**

```bash
git add tests/Feature/FormContractTest.php tests/fixtures/form-contract.json
git commit -m "test: form contract snapshot guarding the redesign

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 2: Design system stylesheet and Blade components

**Files:**
- Create: `public/css/app.css`
- Create: `resources/views/components/page-header.blade.php`, `card.blade.php`, `empty-state.blade.php`, `badge.blade.php`, `code-block.blade.php`
- Test: `tests/Feature/DesignComponentsTest.php`

**Interfaces:**
- Produces (Blade):
  - `<x-page-header title="…" description="…" :breadcrumbs="['Projects' => url, 'storefront' => null]">` with optional `<x-slot:actions>`.
  - `<x-card title="…" :flush="false">` with optional `<x-slot:actions>`; `flush` removes body padding (for tables).
  - `<x-empty-state text="…" image="/images/…">` with optional default slot for an action.
  - `<x-badge variant="on|off|critical|warn|neutral|type|env-dev|env-staging|env-prod|role-admin|role-editor|role-viewer">TEXT</x-badge>`.
  - `<x-code-block summary="Published rules" :data="$array" />` (pretty JSON inside `<details>`).
- Produces (CSS classes used by every later task): `.btn .btn-primary .btn-secondary .btn-ghost .btn-danger .btn-sm`, `.field .field-label .field-help .field-error`, `.form-row`, `.checkbox`, `.switch`, `.table-wrap .table`, `.mono .nowrap .muted .num`, `.grid-2 .grid-3 .stack .cluster`, `.card-section .section-label`, `.stat-grid .stat .stat-label .stat-value`, `.meter`, `.chip`, `.timeline`, `.flash .flash-success .flash-error`, `.copy-btn`, `.diff-added .diff-removed .diff-changed`, plus existing image classes `.project-thumb .project-banner .status-banner .empty-state`.

- [ ] **Step 1: Write the failing component tests**

```php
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
        $html = Blade::render('<x-card title="Targets" flush><x-slot:actions><button>Add</button></x-slot:actions>BODY</x-card>');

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
```

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --filter=DesignComponentsTest`
Expected: FAIL (`Unable to locate a class or view for component [page-header]`).

- [ ] **Step 3: Create the components**

`resources/views/components/page-header.blade.php`:

```blade
@props(['title', 'description' => null, 'breadcrumbs' => []])

<header {{ $attributes->merge(['class' => 'page-header']) }}>
    <div class="page-header-text">
        @if(count($breadcrumbs))
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                @foreach($breadcrumbs as $label => $url)
                    @if($url)
                        <a href="{{ $url }}">{{ $label }}</a>
                    @else
                        <span aria-current="page">{{ $label }}</span>
                    @endif
                    @unless($loop->last)<span class="breadcrumb-sep" aria-hidden="true">/</span>@endunless
                @endforeach
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if($description)
            <p class="page-description">{{ $description }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($actions)
        <div class="page-actions">{{ $actions }}</div>
    @endisset
</header>
```

`resources/views/components/card.blade.php`:

```blade
@props(['title' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => 'card']) }}>
    @if($title || isset($actions))
        <div class="card-header">
            @if($title)<h2 class="card-title">{{ $title }}</h2>@endif
            @isset($actions)<div class="card-actions">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div class="card-body{{ $flush ? ' card-body-flush' : '' }}">
        {{ $slot }}
    </div>
</section>
```

`resources/views/components/empty-state.blade.php`:

```blade
@props(['text', 'image' => null])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    @if($image)
        <img src="{{ $image }}" alt="" width="240" height="160" loading="lazy" decoding="async">
    @endif
    <p>{{ $text }}</p>
    {{ $slot }}
</div>
```

`resources/views/components/badge.blade.php`:

```blade
@props(['variant' => 'neutral'])

<span {{ $attributes->merge(['class' => 'badge badge-'.$variant]) }}>{{ $slot }}</span>
```

`resources/views/components/code-block.blade.php`:

```blade
@props(['summary' => 'Show JSON', 'data' => null])

<details {{ $attributes->merge(['class' => 'code-block']) }}>
    <summary>{{ $summary }}</summary>
    <pre>{{ json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
</details>
```

- [ ] **Step 4: Create `public/css/app.css`**

```css
/* =========================================================================
   FlagForge design system. Sections: tokens, base, layout, components,
   pages, auth & status. Loaded after the legacy admin.css until Task 9.
   ========================================================================= */

/* ---- Tokens ------------------------------------------------------------ */
:root {
    --bg: #f5f7f8;
    --surface: #ffffff;
    --surface-2: #f8fafb;
    --border: #e3e8ec;
    --border-strong: #cfd8df;
    --text: #13202b;
    --text-2: #4b5d6b;
    --text-3: #7a8a97;

    --brand: #0f766e;
    --brand-hover: #0b5f58;
    --brand-tint: #e6f4f2;
    --brand-ink: #0b3f3b;

    --ok: #067647;
    --ok-tint: #ecfdf3;
    --warn: #b54708;
    --warn-tint: #fff6ed;
    --critical: #c2410c;
    --critical-tint: #fff1e6;
    --danger: #b42318;
    --danger-tint: #fef3f2;
    --info: #1d4ed8;
    --info-tint: #eef4ff;

    --space-1: 4px;
    --space-2: 8px;
    --space-3: 12px;
    --space-4: 16px;
    --space-5: 24px;
    --space-6: 32px;

    --radius-sm: 8px;
    --radius: 12px;
    --shadow-sm: 0 1px 2px rgba(16, 24, 40, 0.05);
    --shadow-md: 0 8px 24px -12px rgba(16, 24, 40, 0.18);
    --focus: 0 0 0 3px rgba(15, 118, 110, 0.25);

    --font-ui: "Space Grotesk", "Avenir Next", "Segoe UI", sans-serif;
    --font-mono: "IBM Plex Mono", "Consolas", monospace;
}

/* ---- Base -------------------------------------------------------------- */
body.app-body {
    margin: 0;
    background: var(--bg);
    color: var(--text);
    font-family: var(--font-ui);
    font-size: 14px;
    line-height: 1.5;
}

.app-body a {
    color: var(--brand-ink);
    text-decoration: none;
}

.app-body a:hover {
    color: var(--brand);
    text-decoration: underline;
    text-underline-offset: 2px;
}

.app-body h1, .app-body h2, .app-body h3, .app-body h4 {
    margin: 0;
    line-height: 1.25;
    font-weight: 600;
}

.mono { font-family: var(--font-mono); font-size: 0.92em; }
.nowrap { white-space: nowrap; }
.muted { color: var(--text-2); }
.subtle { color: var(--text-3); }
.num { font-variant-numeric: tabular-nums; text-align: right; }

.visually-hidden {
    position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
    overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
}

/* ---- Layout ------------------------------------------------------------ */
.app {
    display: grid;
    grid-template-columns: 240px minmax(0, 1fr);
    min-height: 100vh;
}

.sidebar {
    position: sticky;
    top: 0;
    height: 100vh;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: var(--space-5);
    padding: var(--space-5) var(--space-3);
    background: var(--surface);
    border-right: 1px solid var(--border);
}

.sidebar-brand {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    padding: 0 var(--space-3);
    font-weight: 700;
    font-size: 18px;
    color: var(--text);
}

.sidebar-brand-mark {
    width: 12px;
    height: 12px;
    border-radius: 3px;
    background: var(--brand);
}

.nav-group { display: flex; flex-direction: column; gap: 2px; }

.nav-group-label {
    padding: 0 var(--space-3) var(--space-1);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--text-3);
}

.nav-group-label .mono { text-transform: none; letter-spacing: 0; color: var(--text-2); }

.nav-link {
    display: block;
    padding: 7px var(--space-3);
    border-left: 2px solid transparent;
    border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
    color: var(--text-2);
    font-weight: 500;
}

.app-body .nav-link:hover { background: var(--surface-2); color: var(--text); text-decoration: none; }

.nav-link.is-active {
    border-left-color: var(--brand);
    background: var(--brand-tint);
    color: var(--brand-ink);
    font-weight: 600;
}

.sidebar-footer {
    margin-top: auto;
    padding: var(--space-3);
    border-top: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    gap: var(--space-2);
}

.sidebar-user { font-weight: 600; overflow-wrap: anywhere; }

.main { min-width: 0; padding: var(--space-6) var(--space-6) 48px; }
.main-inner { max-width: 1200px; margin: 0 auto; }

.mobile-bar { display: none; }

@media (max-width: 900px) {
    .app { grid-template-columns: minmax(0, 1fr); }
    .sidebar {
        position: fixed; inset: 0 auto 0 0; z-index: 40; width: 260px;
        transform: translateX(-100%); transition: transform 0.2s ease;
        box-shadow: var(--shadow-md);
    }
    .app.nav-open .sidebar { transform: none; }
    .mobile-bar {
        display: flex; align-items: center; justify-content: space-between;
        padding: var(--space-3) var(--space-4);
        background: var(--surface); border-bottom: 1px solid var(--border);
        position: sticky; top: 0; z-index: 30;
    }
    .main { padding: var(--space-5) var(--space-4) 40px; }
}

/* Page header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: var(--space-4);
    flex-wrap: wrap;
    margin-bottom: var(--space-5);
}

.breadcrumbs { display: flex; flex-wrap: wrap; gap: 6px; font-size: 13px; color: var(--text-3); margin-bottom: var(--space-1); }
.breadcrumbs a { color: var(--text-2); }
.breadcrumb-sep { color: var(--border-strong); }
.page-title { font-size: 24px; font-weight: 700; letter-spacing: -0.01em; }
.page-description { margin: var(--space-1) 0 0; color: var(--text-2); max-width: 70ch; }
.page-actions { display: flex; gap: var(--space-2); flex-wrap: wrap; }

/* Grids and stacks */
.stack { display: flex; flex-direction: column; gap: var(--space-4); }
.cluster { display: flex; flex-wrap: wrap; align-items: center; gap: var(--space-2); }
.grid-2 { display: grid; gap: var(--space-4); grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); }
.grid-3 { display: grid; gap: var(--space-4); grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }

/* ---- Components -------------------------------------------------------- */

/* Card */
.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    margin-bottom: var(--space-5);
    min-width: 0;
}

.grid-2 > .card, .grid-3 > .card { margin-bottom: 0; }

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-4) var(--space-5);
    border-bottom: 1px solid var(--border);
}

.card-title { font-size: 16px; font-weight: 600; }
.card-actions { display: flex; gap: var(--space-2); flex-wrap: wrap; }
.card-body { padding: var(--space-5); }
.card-body-flush { padding: 0; }

.card-section { padding: var(--space-4) var(--space-5); }
.card-section + .card-section { border-top: 1px solid var(--border); }
.card-body > .card-section:first-child { padding-top: 0; }
.card-body > .card-section { padding-left: 0; padding-right: 0; }

.section-label {
    margin: 0 0 var(--space-2);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--text-3);
}

/* Buttons */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 38px;
    padding: 0 var(--space-4);
    border: 1px solid transparent;
    border-radius: var(--radius-sm);
    font: 600 14px/1 var(--font-ui);
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.15s, border-color 0.15s, color 0.15s;
}

.app-body .btn:hover, .btn:hover { text-decoration: none; }
.btn:focus-visible { outline: none; box-shadow: var(--focus); }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-sm { height: 30px; padding: 0 var(--space-3); font-size: 13px; }

.btn-primary { background: var(--brand); color: #fff; }
.app-body .btn-primary:hover, .btn-primary:hover { background: var(--brand-hover); color: #fff; }

.btn-secondary { background: var(--surface); color: var(--text); border-color: var(--border-strong); }
.app-body .btn-secondary:hover, .btn-secondary:hover { background: var(--surface-2); color: var(--text); }

.btn-ghost { background: transparent; color: var(--text-2); }
.app-body .btn-ghost:hover, .btn-ghost:hover { background: var(--surface-2); color: var(--text); }

.btn-danger { background: transparent; color: var(--danger); border-color: transparent; }
.app-body .btn-danger:hover, .btn-danger:hover { background: var(--danger); color: #fff; }

form.inline { display: inline; margin: 0; }

/* Forms */
.field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.field-label { font-size: 13px; font-weight: 600; color: var(--text-2); }
.field-help { font-size: 12px; color: var(--text-3); }
.field-error { font-size: 12px; color: var(--danger); }

.app-body input[type="text"],
.app-body input[type="email"],
.app-body input[type="password"],
.app-body input[type="number"],
.app-body input[type="url"],
.app-body input[type="date"],
.app-body input[type="datetime-local"],
.app-body input:not([type]),
.app-body select,
.app-body textarea {
    height: 38px;
    padding: 0 var(--space-3);
    border: 1px solid var(--border-strong);
    border-radius: var(--radius-sm);
    background: var(--surface);
    color: var(--text);
    font: 400 14px var(--font-ui);
    min-width: 0;
}

.app-body textarea { height: auto; min-height: 88px; padding: var(--space-2) var(--space-3); line-height: 1.5; }
.app-body input:focus, .app-body select:focus, .app-body textarea:focus { outline: none; border-color: var(--brand); box-shadow: var(--focus); }
.app-body [aria-invalid="true"] { border-color: var(--danger); }

.form-row { display: flex; flex-wrap: wrap; align-items: flex-end; gap: var(--space-3); }
.form-row .field { flex: 1 1 160px; }
.form-row .field-narrow { flex: 0 1 110px; }

.checkbox { display: inline-flex; align-items: center; gap: var(--space-2); height: 38px; color: var(--text-2); font-weight: 500; }
.checkbox input { width: 16px; height: 16px; accent-color: var(--brand); margin: 0; }

/* Switch: a checkbox drawn as a toggle */
.switch { display: inline-flex; align-items: center; gap: var(--space-2); cursor: pointer; font-weight: 500; color: var(--text-2); }
.switch input {
    appearance: none; -webkit-appearance: none; margin: 0;
    width: 36px; height: 20px; border-radius: 999px;
    background: var(--border-strong); position: relative; cursor: pointer;
    transition: background-color 0.15s;
}
.switch input::after {
    content: ""; position: absolute; top: 2px; left: 2px;
    width: 16px; height: 16px; border-radius: 50%; background: #fff;
    box-shadow: var(--shadow-sm); transition: transform 0.15s;
}
.switch input:checked { background: var(--brand); }
.switch input:checked::after { transform: translateX(16px); }
.switch input:focus-visible { outline: none; box-shadow: var(--focus); }

/* Tables */
.table-wrap { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; }
.table th {
    padding: 10px var(--space-4);
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-3);
    background: var(--surface-2);
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
}
.table td { padding: 12px var(--space-4); border-bottom: 1px solid var(--border); vertical-align: middle; }
.table tr:last-child td { border-bottom: 0; }
.table tbody tr:hover td { background: var(--surface-2); }
.table .actions { text-align: right; white-space: nowrap; }

/* Badges */
.badge {
    display: inline-flex; align-items: center; gap: 4px;
    height: 22px; padding: 0 8px; border-radius: 999px;
    font-size: 12px; font-weight: 600; line-height: 1; white-space: nowrap;
    border: 1px solid transparent;
}
.badge-neutral { background: var(--surface-2); color: var(--text-2); border-color: var(--border); }
.badge-on { background: var(--ok-tint); color: var(--ok); }
.badge-off { background: var(--surface-2); color: var(--text-3); border-color: var(--border); }
.badge-critical { background: var(--critical-tint); color: var(--critical); }
.badge-warn { background: var(--warn-tint); color: var(--warn); }
.badge-type { background: transparent; color: var(--text-2); border-color: var(--border-strong); font-family: var(--font-mono); font-weight: 500; }
.badge-env-dev { background: var(--info-tint); color: var(--info); }
.badge-env-staging { background: var(--warn-tint); color: var(--warn); }
.badge-env-prod { background: var(--brand-tint); color: var(--brand-ink); }
.badge-role-admin { background: var(--critical-tint); color: var(--critical); }
.badge-role-editor { background: var(--info-tint); color: var(--info); }
.badge-role-viewer { background: var(--surface-2); color: var(--text-2); border-color: var(--border); }

/* Chips (read-only facts like "Country: SE") */
.chip { display: inline-flex; align-items: center; height: 24px; padding: 0 8px; border-radius: 6px; background: var(--surface-2); border: 1px solid var(--border); font-size: 12px; color: var(--text-2); }

/* Rollout meter */
.meter { width: 100%; height: 6px; border-radius: 999px; background: var(--border); overflow: hidden; }
.meter > span { display: block; height: 100%; background: var(--brand); border-radius: inherit; }

/* Stat tiles */
.stat-grid { display: grid; gap: var(--space-3); grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
.stat { padding: var(--space-4); border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--surface-2); }
.stat-label { display: block; font-size: 12px; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; color: var(--text-3); }
.stat-value { display: block; margin-top: var(--space-1); font-size: 22px; font-weight: 700; font-variant-numeric: tabular-nums; }

/* Code block */
.code-block { border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--surface-2); }
.code-block > summary { padding: var(--space-2) var(--space-3); cursor: pointer; font-size: 13px; font-weight: 600; color: var(--text-2); }
.code-block > pre { margin: 0; padding: var(--space-3); max-height: 320px; overflow: auto; border-top: 1px solid var(--border); font: 12.5px/1.55 var(--font-mono); white-space: pre; }

/* Flash */
.flash { display: flex; justify-content: space-between; align-items: flex-start; gap: var(--space-3); padding: var(--space-3) var(--space-4); border-radius: var(--radius-sm); margin-bottom: var(--space-4); border: 1px solid; }
.flash ul { margin: 0; padding-left: 18px; }
.flash-success { background: var(--ok-tint); color: var(--ok); border-color: #abefc6; }
.flash-error { background: var(--danger-tint); color: var(--danger); border-color: #fecdca; }
.flash-close { background: none; border: 0; color: inherit; font-size: 18px; line-height: 1; cursor: pointer; padding: 0; }

/* Empty state */
.empty-state { text-align: center; padding: var(--space-6) var(--space-4); color: var(--text-2); }
.empty-state img { display: block; width: 240px; max-width: 100%; height: auto; margin: 0 auto var(--space-3); border-radius: var(--radius); opacity: 0.9; }
.empty-state p { margin: 0 0 var(--space-3); }

/* Timeline */
.timeline { list-style: none; margin: 0; padding: 0; }
.timeline li { position: relative; padding: 0 0 var(--space-4) var(--space-5); border-left: 2px solid var(--border); margin-left: 6px; }
.timeline li:last-child { padding-bottom: 0; }
.timeline li::before { content: ""; position: absolute; left: -7px; top: 3px; width: 12px; height: 12px; border-radius: 50%; background: var(--surface); border: 2px solid var(--brand); }

/* Copy button */
.copy-btn { margin-left: var(--space-2); }

/* Diff */
.diff-added td { background: var(--ok-tint); }
.diff-removed td { background: var(--danger-tint); }
.diff-changed td { background: var(--warn-tint); }

/* Images (App\Support\Imagery) */
.project-cover-cell { width: 96px; }
.project-thumb { display: block; width: 80px; height: 50px; object-fit: cover; border-radius: var(--radius-sm); }
.project-banner, .status-banner { display: block; width: 100%; height: 120px; object-fit: cover; border-radius: var(--radius); margin-bottom: var(--space-5); }
.status-banner { height: 160px; }

/* ---- Pages ------------------------------------------------------------- */
/* Page-specific rules are appended below by later tasks. */
```

- [ ] **Step 5: Run the component tests and the full suite**

Run: `php artisan test --filter=DesignComponentsTest` → PASS (3 tests).
Run: `php artisan test` → all pass (nothing loads `app.css` yet).

- [ ] **Step 6: Commit**

```bash
git add public/css/app.css resources/views/components tests/Feature/DesignComponentsTest.php
git commit -m "feat: design system stylesheet and Blade components

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 3: Sidebar layout

**Files:**
- Modify (rewrite): `resources/views/layouts/admin.blade.php`
- Test: `tests/Feature/AdminLayoutTest.php`

**Interfaces:**
- Consumes: `app.css` classes from Task 2.
- Produces: layout with `<body class="app-body">`, `.app` grid, sidebar (global links + project section when a project is in the route), flash banners, `@yield('content')` rendered directly inside `.main-inner` (no wrapping card). Loads `css/admin.css` then `css/app.css`.

- [ ] **Step 1: Write the failing layout tests**

```php
<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function memberOf(Project $project): User
    {
        $user = User::factory()->create(['role' => 'VIEWER']);
        ProjectMembership::query()->create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => 'ADMIN']);

        return $user;
    }

    public function test_sidebar_shows_global_links_and_marks_the_active_one(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('class="sidebar"', false)
            ->assertSee('href="'.route('admin.audit.index').'"', false)
            ->assertSee('href="'.route('admin.observability.index').'"', false)
            ->assertSee('class="nav-link is-active" aria-current="page" href="'.route('admin.projects.index').'"', false)
            ->assertDontSee('>Dashboard<', false)
            ->assertSee('css/app.css', false);
    }

    public function test_project_pages_get_a_project_section_in_the_sidebar(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->get(route('admin.flags.index', $project))
            ->assertOk()
            ->assertSee('storefront')
            ->assertSee('href="'.route('admin.projects.show', $project).'"', false)
            ->assertSee('class="nav-link is-active" aria-current="page" href="'.route('admin.flags.index', $project).'"', false)
            ->assertSee('href="'.route('admin.segments.index', $project).'"', false)
            ->assertSee('href="'.route('admin.api-keys.index', $project).'"', false)
            ->assertSee('href="'.route('admin.webhooks.index', $project).'"', false)
            ->assertSee('href="'.route('admin.members.index', $project).'"', false);
    }

    public function test_global_pages_have_no_project_section(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->get(route('admin.audit.index'))
            ->assertOk()
            ->assertDontSee('href="'.route('admin.segments.index', $project).'"', false);
    }

    public function test_status_flash_renders_as_a_dismissible_banner(): void
    {
        $project = Project::query()->create(['name' => 'storefront']);

        $this->actingAs($this->memberOf($project))
            ->withSession(['status' => 'Saved it.'])
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('class="flash flash-success"', false)
            ->assertSee('Saved it.');
    }
}
```

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --filter=AdminLayoutTest`
Expected: FAIL (no `class="sidebar"`).

- [ ] **Step 3: Rewrite `resources/views/layouts/admin.blade.php`**

```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif FlagForge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="app-body">
    @php
        $authUser = auth()->user();
        $currentProject = request()->route('project');
        if (is_numeric($currentProject) && $authUser) {
            $currentProject = \App\Models\Project::query()->find($currentProject);
        }
        $hasProject = $currentProject instanceof \App\Models\Project;
        $projectRole = null;
        if ($authUser && $hasProject) {
            $projectRole = $authUser->memberships()->where('project_id', $currentProject->id)->value('role');
        }
        $globalRole = strtoupper((string) ($authUser?->role ?? ''));
        $roleVariant = static fn (?string $role): string => match (strtoupper((string) $role)) {
            'ADMIN' => 'role-admin',
            'EDITOR' => 'role-editor',
            'VIEWER' => 'role-viewer',
            default => 'neutral',
        };
        $link = static function (string $href, string $label, bool $active): string {
            $class = $active ? 'nav-link is-active' : 'nav-link';
            $current = $active ? ' aria-current="page"' : '';

            return '<a class="'.$class.'"'.$current.' href="'.e($href).'">'.e($label).'</a>';
        };
    @endphp

    <div class="app" id="app">
        <div class="mobile-bar">
            <span class="sidebar-brand"><span class="sidebar-brand-mark" aria-hidden="true"></span>FlagForge</span>
            <button type="button" class="btn btn-secondary btn-sm" aria-controls="sidebar" aria-expanded="false"
                    onclick="var a=document.getElementById('app');var o=a.classList.toggle('nav-open');this.setAttribute('aria-expanded',o)">Menu</button>
        </div>

        <aside class="sidebar" id="sidebar">
            <a class="sidebar-brand" href="{{ route('admin.projects.index') }}"><span class="sidebar-brand-mark" aria-hidden="true"></span>FlagForge</a>

            <nav class="nav-group" aria-label="Main">
                {!! $link(route('admin.projects.index'), 'Projects', request()->routeIs('admin.projects.index')) !!}
                {!! $link(route('admin.audit.index'), 'Audit Log', request()->routeIs('admin.audit.*')) !!}
                {!! $link(route('admin.observability.index'), 'Observability', request()->routeIs('admin.observability.*')) !!}
            </nav>

            @if($hasProject)
                <nav class="nav-group" aria-label="Project">
                    <span class="nav-group-label">Project · <span class="mono">{{ $currentProject->name }}</span></span>
                    {!! $link(route('admin.projects.show', $currentProject), 'Overview', request()->routeIs('admin.projects.show', 'admin.environments.*', 'admin.publish-requests.*')) !!}
                    {!! $link(route('admin.flags.index', $currentProject), 'Flags', request()->routeIs('admin.flags.*', 'admin.rules.*', 'admin.targets.*', 'admin.variants.*', 'admin.segment-rules.*')) !!}
                    {!! $link(route('admin.segments.index', $currentProject), 'Segments', request()->routeIs('admin.segments.*')) !!}
                    {!! $link(route('admin.api-keys.index', $currentProject), 'API Keys', request()->routeIs('admin.api-keys.*')) !!}
                    {!! $link(route('admin.webhooks.index', $currentProject), 'Webhooks', request()->routeIs('admin.webhooks.*')) !!}
                    {!! $link(route('admin.members.index', $currentProject), 'Members', request()->routeIs('admin.members.*')) !!}
                </nav>
            @endif

            @if($authUser)
                <div class="sidebar-footer">
                    <a class="sidebar-user" href="{{ route('profile.edit') }}">{{ $authUser->email }}</a>
                    <div class="cluster">
                        <x-badge :variant="$roleVariant($globalRole)">GLOBAL: {{ $globalRole ?: 'UNKNOWN' }}</x-badge>
                        @if($projectRole)
                            <x-badge :variant="$roleVariant($projectRole)">PROJECT: {{ strtoupper($projectRole) }}</x-badge>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm">Log out</button>
                    </form>
                </div>
            @endif
        </aside>

        <main class="main">
            <div class="main-inner">
                @if(session('status'))
                    <div class="flash flash-success" role="status">
                        <span>{{ session('status') }}</span>
                        <button type="button" class="flash-close" aria-label="Dismiss" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="flash flash-error" role="alert">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="flash-close" aria-label="Dismiss" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
```

Check route names before relying on them: run `php artisan route:list --except-vendor --json` and confirm `admin.rules.*`, `admin.targets.*`, `admin.variants.*`, `admin.segment-rules.*`, `admin.environments.*`, `admin.publish-requests.*`, `profile.edit`, `logout` exist; drop any pattern that matches nothing (patterns that match nothing are harmless but misleading).

- [ ] **Step 4: Run tests**

Run: `php artisan test --filter=AdminLayoutTest` → PASS (4).
Run: `php artisan test` → all pass, including `FormContractTest` (the logout form is the only form in the layout and keeps method POST, action `/logout`, no fields).

- [ ] **Step 5: Look at it**

Screenshot `projects.index` and `flags.index` (`ffshot.sh` with paths `/admin/projects`, `/admin/projects/1/flags`). Pages still use their old inner markup — that is expected until their task; check the sidebar, header area and that nothing overflows.

- [ ] **Step 6: Commit**

```bash
git add resources/views/layouts/admin.blade.php tests/Feature/AdminLayoutTest.php
git commit -m "feat: sidebar layout with project navigation and flash banners

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

## Page tasks (4–8): shared rules

Every page task restructures existing Blade views with the components and classes from Tasks 2–3. These rules apply to all of them:

1. **Read the current view fully first.** Every `<form>` keeps its `method`, `action`, `@csrf`, `@method` and every field `name`/`value`. Labels, wrappers, order and classes may change.
2. **Page shell:** start with `<x-page-header>` (breadcrumbs: `Projects` → project name → page; title; one-line description reusing the page's existing intro text; primary action in `<x-slot:actions>` only when the page has a single obvious one). Remove old `<h2>`, `.page-intro`, `.back-link`, `.project-toolbar`/`.chip-link` navigation (now in the sidebar).
3. **Sections:** `<x-card title="…">` for each section; tables inside `<x-card flush>` wrapped in `<div class="table-wrap"><table class="table">`. Never put a card inside a card; sub-parts use `.card-section` + `.section-label`.
4. **Forms:** `.field` (label `.field-label` above input) and `.form-row` for one-line add forms; buttons get `btn btn-primary` (the section's main submit), `btn btn-secondary`, `btn btn-ghost` (secondary actions like Regenerate, Export, Cancel) or `btn btn-danger btn-sm` (Remove, Revoke, Reject, Delete, Rollback). Checkboxes: `<label class="checkbox"><input type="checkbox" …> Label</label>`; boolean on/off settings that are the main state of a row use `.switch`. Add `@error('field') <span class="field-error">{{ $message }}</span> @enderror` under fields and `aria-invalid` when `$errors->has('field')`.
5. **Data:** keys, salts, checksums, API keys, IDs → `.mono`. Relative times → `<span class="nowrap" title="{{ $model->created_at }}">{{ $model->created_at?->diffForHumans() }}</span>`. Status → `<x-badge>` (`on`/`off`, `critical`, env `env-dev|env-staging|env-prod` via `'env-'.$environment->key` when the key is one of those, else `neutral`).
6. **Empty tables:** replace "No X yet." rows with `<x-empty-state text="No X yet." />` (keep the exact sentence).
7. **JSON:** any `<pre>` with JSON becomes `<x-code-block summary="…" :data="…" />` passing the same data structure that was being `json_encode`d.
8. **Page CSS:** add any page-specific rules to the `/* ---- Pages ---- */` section of `public/css/app.css` under a comment naming the page; reuse existing components first.
9. **Verify:** `php artisan test` all green (FormContractTest proves forms unchanged); screenshot each changed page with `ffshot.sh` and look at it; check the page has no horizontal page scroll.
10. **Commit** only the files of the task.

---

### Task 4: Simple pages — Projects, Profile, Members, Segments

**Files:**
- Modify: `resources/views/admin/projects/index.blade.php`, `resources/views/profile/edit.blade.php` (and its partials under `resources/views/profile/partials/` if any), `resources/views/admin/members/index.blade.php`, `resources/views/admin/segments/index.blade.php`, `resources/views/admin/segments/show.blade.php`
- Modify: `public/css/app.css` (Pages section)

**Interfaces:**
- Consumes: Tasks 2–3 components/classes; `\App\Support\Imagery::projectCover($id)['thumb']` and `\App\Support\Imagery::EMPTY_PROJECTS` (already used by the projects index; keep them).

- [ ] **Step 1: Projects index** — header "Projects" (description: the existing intro sentence). "New project" becomes a card with a `.form-row`: `.field` "Name" + `btn btn-primary` "Create Project". "All projects" card (flush) with the table: cover thumbnail cell (keep `project-cover-cell`/`project-thumb` markup and `loading="lazy"`), ID in `.mono .subtle`, name as link (font-weight 600), created as a relative time span. Empty: `<x-empty-state text="No projects yet. Create your first one above." :image="\App\Support\Imagery::EMPTY_PROJECTS" />` inside the card body (keep the `ImageryTest` expectations: `EMPTY_PROJECTS` path and the thumb path with `loading="lazy"` must still render).

- [ ] **Step 2: Profile** — header "Profile" (breadcrumb only "Profile"); each existing form section (profile info, password, delete account if present) becomes its own `<x-card title="…">`; delete-account submit is `btn btn-danger`.

- [ ] **Step 3: Members** — header "Members" with project breadcrumbs. Invite form as a card with `.form-row` (email, role select, primary "Invite"). Members table (flush): email, role as `<x-badge :variant="'role-'.strtolower($role)">`, change-role form inline (`.form-row`, select + `btn btn-secondary btn-sm`), remove as `btn btn-danger btn-sm`. Pending invitations (if rendered today) as a second flush card table with revoke as `btn btn-danger btn-sm`.

- [ ] **Step 4: Segments index and show** — index: header "Segments" + create form card + flush table (name link, member count if shown, created). Show: header with segment name in `.mono` and breadcrumbs `Projects / {project} / Segments / {segment}`; add-member `.form-row`; members table with remove `btn btn-danger btn-sm`; empty state with the existing sentence.

- [ ] **Step 5: Verify**

Run: `php artisan test` → all pass.
Screenshot: `/admin/projects`, `/profile`, `/admin/projects/1/members`, `/admin/projects/1/segments`, `/admin/projects/1/segments/1`. Look at each.

- [ ] **Step 6: Commit**

```bash
git add resources/views/admin/projects/index.blade.php resources/views/profile resources/views/admin/members resources/views/admin/segments public/css/app.css
git commit -m "feat: redesign projects, profile, members and segments pages

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 5: API keys, Webhooks, Observability

**Files:**
- Modify: `resources/views/admin/api-keys/index.blade.php`, `resources/views/admin/webhooks/index.blade.php`, `resources/views/admin/observability/index.blade.php`
- Modify: `public/css/app.css` (Pages section)

**Interfaces:**
- Consumes: Tasks 2–3; `.copy-btn`, `.stat-grid/.stat/.stat-label/.stat-value`.

- [ ] **Step 1: API keys** — header "API Keys" with project breadcrumbs. Create form card (`.form-row`: name, environment select, primary "Create key"). If a freshly created plain-text key is flashed (whatever session key the current view reads), show it in a highlighted `.card-section` with the key in `.mono` and a copy button:

```blade
<button type="button" class="btn btn-secondary btn-sm copy-btn"
        onclick="navigator.clipboard.writeText(this.dataset.copy).then(() => { this.textContent = 'Copied'; setTimeout(() => this.textContent = 'Copy', 1500) })"
        data-copy="{{ $plainKey }}">Copy</button>
```

Keys table (flush): name, environment badge, key prefix/last-four in `.mono`, created/last used as relative times, revoke `btn btn-danger btn-sm`.

- [ ] **Step 2: Webhooks** — header "Webhooks". Create form card (URL field full width, event checkboxes as `.checkbox` in a `.cluster`, primary "Add webhook"). Endpoints table (flush): URL in `.mono` (truncate long URLs with `max-width` + ellipsis via a page rule), events as `.chip`s, active as `<x-badge>`, secret (if shown) in `.mono` with the same copy button, actions as `btn-danger btn-sm`. Delivery log (if present) as a second flush card with status badges (`on` for 2xx, `critical` otherwise) and relative times.

- [ ] **Step 3: Observability** — header "Observability". Every metric currently shown in `status-tile`s becomes a `.stat` inside a `.stat-grid` (label → `.stat-label`, value → `.stat-value`), grouped in cards with the existing group headings as card titles. Any SLO status pill becomes `<x-badge>` (`on` for ok, `critical` for breach, `neutral` otherwise — map from the value the view already has).

- [ ] **Step 4: Verify** — `php artisan test` all pass; screenshot `/admin/projects/1/api-keys`, `/admin/projects/1/webhooks`, `/admin/observability`.

- [ ] **Step 5: Commit**

```bash
git add resources/views/admin/api-keys resources/views/admin/webhooks resources/views/admin/observability public/css/app.css
git commit -m "feat: redesign API keys, webhooks and observability pages

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 6: Project overview page

**Files:**
- Modify: `resources/views/admin/projects/show.blade.php`
- Modify: `public/css/app.css` (Pages section)

**Interfaces:**
- Consumes: Tasks 2–3; `\App\Support\Imagery::projectCover($project->id)['banner']` (keep the banner `<img class="project-banner" …>` — `ImageryTest` asserts it).

- [ ] **Step 1: Header and checklist** — banner image first, then `<x-page-header :title="$project->name" description="Environments, releases and approvals for this project." :breadcrumbs="['Projects' => route('admin.projects.index'), $project->name => null]">`. Remove the chip toolbar. "Getting started" stays a card titled exactly "Getting started" with the same step texts and links (tests assert "Getting started" and "Create a flag"); render steps as a list with `<x-badge variant="on">done</x-badge>` / numbered `<x-badge variant="neutral">1</x-badge>`.

- [ ] **Step 2: Environments** — a `.grid-3` of `<x-card>` per environment, title = environment name/key with an env badge in the actions slot. Inside, `.card-section`s with `.section-label`s:
  - **Release**: published vN / draft vN as badges, "View diff" link as `btn btn-ghost btn-sm`.
  - **Policy**: the policy form as `.field`s + `.checkbox`es + `btn btn-secondary btn-sm` "Save policy" (keep the button's existing text if a test asserts it — check with `grep -rn "Save Policy" tests`).
  - **Publish**: break-glass field + publish / request-publish button as `btn btn-primary` (prod) — keep all fields.
  - **Pending requests**: list items with meta (requester, critical badge, scheduled time) and approve (`btn btn-primary btn-sm`) / reject (`btn btn-danger btn-sm`).
  - **Snapshots**: compact list, version in `.mono`, relative time, Rollback `btn btn-danger btn-sm`.

- [ ] **Step 3: Test evaluate** — its own card "Test Evaluate": fields in a `.form-row` (environment, user key, mode, country, device, app version), primary "Run Evaluation". Results (session `evaluation_results`) render as a `.table` (flag key `.mono`, value, reason) inside the same card, or `<x-code-block>` if the current view prints raw JSON.

- [ ] **Step 4: Release lineage** — card "Release Lineage (Latest 50)" rendering the same rows as a `.timeline`: each `<li>` shows the event/action as a badge, environment, actor and a relative time span; extra columns go into a `.subtle` line.

- [ ] **Step 5: Verify** — `php artisan test` all pass (ProjectOnboardingTest, ImageryTest, FormContractTest); screenshot `/admin/projects/1`.

- [ ] **Step 6: Commit**

```bash
git add resources/views/admin/projects/show.blade.php public/css/app.css
git commit -m "feat: redesign the project overview page

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 7: Flag page and flags list

**Files:**
- Modify: `resources/views/admin/flags/show.blade.php`, `resources/views/admin/flags/index.blade.php`
- Modify: `public/css/app.css` (Pages section)

**Interfaces:**
- Consumes: Tasks 2–3.

- [ ] **Step 1: Flags list** — header "Flags". Create-flag card: `.form-row` with key (`.mono` input via class), type select, description, primary "Create flag" (keep the existing button text if `ProjectOnboardingTest`/`StringFlagAdminTest` assert it — grep tests for the label). Table (flush): key as link in `.mono`, type badge (`type`), critical badge, per-environment on/off badges if currently shown, description `.muted`. Empty state with the existing sentence.

- [ ] **Step 2: Flag header and edit section** — `<x-page-header>` with title = flag key (wrap in `<span class="mono">` via the default slot is not possible in `title`; instead pass `title="{{ $flag->key }}"` and add `.page-title-mono` modifier in the header's `class` attribute → CSS `.page-title-mono .page-title { font-family: var(--font-mono); }`), breadcrumbs `Projects / {project} / Flags / {key}`, and in the default slot a `.cluster` with `<x-badge variant="type">{{ $flag->type }}</x-badge>`, critical badge, archived badge. Description under it. "Edit flag" becomes a card with description field, Critical / Archived as `.checkbox`es and primary "Save".

- [ ] **Step 3: Environment rules** — card "Environment Rules" whose body is a `.grid-3` of per-environment panels (`.rule-panel`, not cards — add CSS: border 1px var(--border), radius var(--radius-sm), padding var(--space-4), background var(--surface-2)). Each panel, for one `$rule`:
  - Top row: env badge, on/off badge, rollout `NN%` and a `.meter` with `<span style="width: {{ $rule->rollout_percentage ?? 0 }}%">` (use the actual rollout attribute the view uses today), conditions as `.chip`s (e.g. `Country: SE`) or `.subtle` "No conditions".
  - The existing update form: `.switch` for enabled (same input name/value), rollout `.field` (`.field-narrow`), country/device/min/max version `.field`s in a `.form-row`, `btn btn-primary btn-sm` "Update".
  - Salt: `.mono .subtle` value + the regenerate form with `btn btn-ghost btn-sm` "Regenerate salt".
  Then the published rules snapshot as `<x-code-block summary="Published rules snapshot" :data="…same array as today…" />`.

- [ ] **Step 4: Variants (STRING flags), Targets, Segment rules** — each its own card with: a one-line `.form-row` add form (`btn btn-primary btn-sm`), a `.table-wrap .table` list with values in `<x-badge>` (`on`/`off` for true/false, `neutral` for strings) and remove as `btn btn-danger btn-sm`, an empty state with the existing sentence, and the "Published …: N" line as `.subtle` in the card's actions slot.

- [ ] **Step 5: Verify** — `php artisan test` all pass (StringFlag*, FormContractTest flags.show.*); screenshot `/admin/projects/1/flags`, `/admin/projects/1/flags/2` (rollout flag) and the STRING flag created in the preview DB (create one through the UI or skip if absent).

- [ ] **Step 6: Commit**

```bash
git add resources/views/admin/flags public/css/app.css
git commit -m "feat: redesign the flag page and flags list

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 8: Audit log and environment diff

**Files:**
- Modify: `resources/views/admin/audit/index.blade.php`, `resources/views/admin/environments/diff.blade.php`
- Modify: `public/css/app.css` (Pages section)

**Interfaces:**
- Consumes: Tasks 2–3; `.diff-added/.diff-removed/.diff-changed`.

- [ ] **Step 1: Audit log** — header "Audit Log" (description: existing intro), Export JSONL / Export CSV as `btn btn-ghost` in the actions slot (keep their hrefs/forms exactly). Filter card with a `.form-row` (action, entity, actor email, from, to) and primary "Filter". Entries card (flush) table: time (relative, nowrap, title=exact), action as `<x-badge variant="neutral">` in `.mono`, entity in `.mono`, actor, checksum first 10 chars in `.mono .subtle` with full checksum in `title`, details as a single `<details class="code-block">` whose body shows Chain / Before / After as three `<pre>`s — on wide screens Before and After side by side (page CSS: `.audit-diff { display: grid; gap: var(--space-3); grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }`). Fix the overflow: the table sits in `.table-wrap`; the details column has `min-width: 320px`.

- [ ] **Step 2: Environment diff** — header "Draft vs published · {environment}" with breadcrumbs to the project. Each changed item as a table row with `.diff-added`, `.diff-removed` or `.diff-changed` on the `<tr>` according to the change type the view already computes; values in `.mono`; the publish/back actions as buttons in the header actions slot (keep forms intact).

- [ ] **Step 3: Verify** — `php artisan test` all pass; screenshot `/admin/audit-logs` and `/admin/projects/1/environments/1/diff`; confirm no horizontal page scroll on the audit log.

- [ ] **Step 4: Commit**

```bash
git add resources/views/admin/audit resources/views/admin/environments public/css/app.css
git commit -m "feat: redesign the audit log and environment diff

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```

---

### Task 9: Auth and status pages on the new stylesheet; remove admin.css

**Files:**
- Modify: `resources/views/auth/*.blade.php` (6 files + `auth/partials/hero.blade.php`), `resources/views/status.blade.php`, `resources/views/invitations/*.blade.php`, `resources/views/layouts/admin.blade.php` (drop the admin.css link)
- Modify: `public/css/app.css` (new "Auth & status" section)
- Delete: `public/css/admin.css`
- Modify: `README.md` screenshots (`docs/screenshots/*.png`)

- [ ] **Step 1: Move the auth/status styles** — copy these rule blocks verbatim from `public/css/admin.css` into a `/* ---- Auth & status ---- */` section at the end of `app.css`: `body.login-page`, every rule whose selector starts with `.login-` (including `.login-hero`, `.login-shell`, `.login-panel`, `.login-kicker`, `.login-points`, `.login-hero-photo`), every `.hero-preview*` rule, all `@keyframes` they use, and every `.status-*` rule used by `status.blade.php` (`.status-grid`, `.status-tile*`, plus `.shell`, `.topbar`, `.brand`, `.nav`, `.content` only as used by `status.blade.php` and `invitations/*` — rename them to `.public-shell`, `.public-topbar`, `.public-brand`, `.public-nav`, `.public-content` in both CSS and those views to avoid clashing with the admin layout).

- [ ] **Step 2: Switch the pages** — in each auth view, `status.blade.php` and `invitations/*`: replace the `admin.css` link with `css/app.css` (same `filemtime` cache-buster), add `app-body` to the `<body>` class list (keep `login-page` where present), convert submit buttons to `btn btn-primary` (full width on auth forms via page rule `.login-panel .btn-primary { width: 100%; }`), links styled as `btn btn-ghost` only where they act as buttons, inputs wrapped in `.field` + `.field-label`, status/error messages as `.flash flash-success` / `.flash flash-error`. Keep `ImageryTest` expectations (hero photo path, status banner path).

- [ ] **Step 3: Drop admin.css** — remove its `<link>` from `layouts/admin.blade.php`, `git rm public/css/admin.css`. Grep: `grep -rn "admin.css" resources/ public/` → no results. Grep views for leftover legacy classes and restyle or remove any you find: `grep -rnE "section-card|chip-link|page-intro|back-link|compact-form|env-block|request-item|snapshot-item|status-tile" resources/views/admin resources/views/profile` → no results.

- [ ] **Step 4: Verify** — `php artisan test` all pass. Screenshot every page once (all `/admin/...` paths from earlier tasks, `/login`, `/register`, `/forgot-password`, `/status`); look for anything that lost styling.

- [ ] **Step 5: README screenshots** — retake `docs/screenshots/login.png`, `project-environments.png` (`/admin/projects/1`), `flag-rollout.png` (`/admin/projects/1/flags/2`), `audit-log.png` (`/admin/audit-logs`) at 1280px with `ffshot.sh` (full-page height ~1600 for the flag page) and copy them over the old files. README text needs no change unless it describes the old pill navigation (grep "Dashboard" in README).

- [ ] **Step 6: Commit**

```bash
git add -A resources/views public/css README.md docs/screenshots
git commit -m "feat: auth and status pages on the new stylesheet; remove admin.css

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"
```
