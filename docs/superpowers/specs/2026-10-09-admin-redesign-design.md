# Admin UI Redesign — Design

## Goal

Make every FlagForge screen look and feel like a mature product while keeping
its identity: light theme, teal brand, Space Grotesk + IBM Plex Mono. Fix the
structural problems (flat navigation, one button style for everything,
editing forms crammed into table cells, nested cards, raw JSON dumps, a page
width that breaks on the audit log) without changing any behaviour.

## Context

- 13 admin views all extend `resources/views/layouts/admin.blade.php` and
  share one stylesheet, `public/css/admin.css` (~1,000 lines, grown
  incrementally). Auth pages (`auth/*`) and `status.blade.php` are standalone
  documents that load the same stylesheet.
- No frontend build step (no Vite/Tailwind); the CSS is served as-is with a
  `filemtime` cache-buster.
- `resources/views/components/` does not exist yet.
- Tests assert on rendered text in places (e.g. "Getting started",
  "Create a flag"), so visible copy that tests rely on must be kept.

## Scope decisions

- **Keep the identity**: light theme only, teal `#0f766e` brand, existing
  fonts. No dark mode.
- **Markup may change, behaviour may not**: routes, HTTP methods, form
  actions, input names/values, CSRF/method fields, authorization checks,
  controllers and models stay exactly as they are. Only presentation changes.
- **Approach**: a small hand-written design system in `admin.css` (rewritten
  into clear sections) plus a few anonymous Blade components. No build tool.
  Rejected: adding Tailwind/Vite (new build step and Dockerfile/Render changes
  for 13 views); patching the existing CSS (keeps the inconsistency and can't
  fix the flag page).
- The **Dashboard** nav item is dropped (it only redirects to the last
  project); the `dashboard` route stays.

## 1. Layout and navigation

- **Sidebar** on the left (≈240px) replaces the pill nav:
  - FlagForge wordmark at the top.
  - Global links: Projects, Audit Log, Observability.
  - When the current route has a project: a project section with the
    project's name and its pages — Overview, Flags, Segments, API Keys,
    Webhooks, Members (today shown as chips on the project page).
  - Active link: teal left border + tinted background, `aria-current="page"`.
  - Footer: user email, role badges (global and project), Log out as a ghost
    button.
- **Page header** on every page: breadcrumbs (e.g. Projects / storefront /
  Flags), title, optional one-line description, primary action on the right.
- **Content width**: max ≈1200px. Wide tables scroll inside their card
  (`overflow-x: auto`); the page itself never scrolls horizontally.
- **Mobile (< 900px)**: sidebar collapses into a top bar with a menu button
  that toggles it (a few lines of inline JS, no library).

## 2. Visual language and components

**Tokens** (CSS custom properties on `:root`): neutral grey scale, brand teal
(+ hover/tint), warning orange (critical/warnings only), danger red
(destructive only), success green, spacing scale (4/8/12/16/24/32), radii
(8/12), one subtle shadow, focus ring.

**Surfaces**: flat light-grey app background (the two radial gradients move
to the login page only). Cards: 1px border, radius 12, near-no shadow.
**No nested cards** — sections inside a card are separated by a divider and a
small heading.

**Typography**: Space Grotesk for UI; IBM Plex Mono only for data (flag keys,
salts, checksums, API keys, IDs). Scale: page title 24px, section heading
16px, body 14px, labels 12px uppercase with letter-spacing.

**Buttons** — four levels, two sizes (default 38px, small 30px), same height
as inputs:
- `btn-primary`: solid teal, one per section.
- `btn-secondary`: white with border.
- `btn-ghost`: text only (Regenerate salt, Export, Cancel…).
- `btn-danger`: red text, solid red on hover (Remove, Reject, Rollback…).

**Forms**: label above field, 38px fields, visible focus ring, grey help text
below, red error text at the field. Checkboxes/switches aligned with labels.
Compact one-line "add" forms (`form-inline`) for adding targets/variants etc.

**Tables**: sentence-case headers, slightly airier rows, subtle row hover,
mono/numeric columns don't wrap. Relative times (`diffForHumans`) never wrap
and carry the exact timestamp in `title`.

**Badges**: on/off (green/grey), environments (dev blue, staging amber, prod
teal), roles, `critical` (orange), flag type (`BOOLEAN`/`STRING`, mono).

**JSON/code**: always inside a collapsible `<details class="code-block">`
with mono text, max-height and scroll — never an open dump.

**Flash messages**: one consistent dismissible banner at the top of the
content area (success green / error red), rendered by the layout.

**Blade components** (anonymous, in `resources/views/components/`):
`page-header` (breadcrumbs, title, description, actions slot), `card`
(optional title/actions), `empty-state` (optional image, text, action),
`badge` (variant), `code-block` (summary + JSON). Views use these instead of
repeating markup.

## 3. Pages

**Flag page** (`admin/flags/show`) — the biggest change:
- Header: flag key in mono, type and critical badges, description, Archive as
  a ghost action. "Edit flag" moves into its own section.
- **Environment rules**: one card per environment (dev, staging, prod)
  instead of the table with forms in cells. Each card: enabled switch,
  rollout as a number with a thin bar, conditions as readable chips
  ("Country: SE"); the edit fields (rollout, country, device, min/max
  version) in an ordered row with Update as primary; the salt in mono with
  Regenerate as a ghost button.
- Published rules snapshot → `code-block`.
- Variants, Targets, Segment rules: each a section with a compact one-line add
  form, a table, and an empty state.

**Project page** (`admin/projects/show`):
- Banner, title, Getting started checklist (when shown), environments as
  cards side by side.
- Each environment card: published/draft versions, policy (approvals,
  two-person critical, break-glass), publish/request-publish, pending publish
  requests with approve/reject, snapshots as a short list with Rollback as a
  danger-ghost button.
- Test evaluate in its own section with a clearly presented result.
- Release lineage as a timeline instead of a table.

**Audit log**: filters as a compact toolbar; each entry a row with time,
action as a badge, entity, actor, short checksum in mono; Before/After in a
collapsible block (side by side on wide screens); Export JSONL/CSV as ghost
buttons on the right. Fixes the page-width overflow.

**Other pages** (Projects, Segments index/show, API Keys, Webhooks, Members,
Observability, environment diff, Profile): page header with primary action,
table or list, empty state. API keys and webhook secrets in mono with a copy
button (small inline JS, `navigator.clipboard`). Observability metrics as
stat tiles. Environment diff: added green, removed red, changed amber.

**Auth pages and status page**: keep their current layouts; adopt the new
buttons, fields and typography.

## Testing and verification

- The full PHPUnit suite passes (81 tests today). Copy that tests assert on
  is kept verbatim.
- Visual check of every page at desktop (1280) and mobile (390) widths
  against the SQLite demo data (seeded preview DB, never Neon), via headless
  Chrome screenshots.
- README screenshots (`docs/screenshots/*.png`) are retaken at the end.

## Explicitly out of scope

- Dark mode
- Any change to routes, controllers, models, validation or permissions
- New features (search, pagination, keyboard shortcuts…)
- A frontend build step
