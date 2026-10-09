# FlagForge

**Live:** [flagforge-ira0.onrender.com](https://flagforge-ira0.onrender.com) · **Status page:** [flagforge-ira0.onrender.com/status](https://flagforge-ira0.onrender.com/status) (live p95 SLO, cache hit rate, audit-chain verification)

FlagForge is a Laravel 12 feature-flag control plane with:
- Admin UI for projects, environments, flags, targets, segments, API keys, and audit logs
- Secure client API key authentication
- Deterministic rollout evaluation with reasons
- Project-scoped RBAC via `project_memberships` (`ADMIN`, `EDITOR`, `VIEWER`)
- Cache-backed compiled config + cache version bump invalidation
- Rate limiting for evaluate endpoint
- Draft/published release workflow per environment
- Rule conditions (`country`, `device`, `app_version_min/max`, `attributes`)
- Admin what-if evaluator (test published vs draft)
- Basic observability metrics page (`/admin/observability`)
- Production publish approval flow (`request -> approve/reject`)
- Multi-step production approval (`FLAGFORGE_PROD_REQUIRED_APPROVALS`, default 2)
- Scheduled production publish after final approval
- Break-glass confirmation (`CONFIRM`) on high-risk actions
- Environment-level governance policies (required approvals, critical/two-person, break-glass)
- Critical flags (`is_critical`) with enforced two-person approval for critical changes
- Approval notifications via email + optional webhook (`FLAGFORGE_APPROVAL_WEBHOOK_URL`)
- Environment diff view before publish
- Release snapshots + rollback
- Cache warmup and benchmark commands (p95 SLO target < 50ms)
- Audit export (JSONL/CSV), retention pruning, optional SIEM channel
- Immutable audit checksum chain + verification command
- Release lineage timeline (request, approve, schedule, publish, rollback)
- PHP SDK with local cache + polling (`sdk/php/FlagForgeClient.php`) and a dependency-free JS SDK (`public/sdk/flagforge.js`)
- Signed outbound webhooks on publish/rollback (HMAC-SHA256, queued delivery, per-endpoint delivery log)
- Public status page surfacing live SLO, cache hit rate, and audit-chain integrity (`/status`)

## Screenshots

<img src="docs/screenshots/login.png" width="700" alt="Sign-in page with the FlagForge control plane hero" />

<img src="docs/screenshots/project-environments.png" width="700" alt="Per-environment release workflow: policy, publish, snapshots, and test evaluation" />

<img src="docs/screenshots/flag-rollout.png" width="700" alt="Flag detail page showing a 25% prod rollout, a critical-flag marker, and a beta-testers segment rule" />

<img src="docs/screenshots/audit-log.png" width="700" alt="Audit log entry with its checksum, proving the immutable chain" />

## Tech
- Laravel 12.x
- PHP 8.3+
- PostgreSQL in `.env.example`
- PHPUnit feature tests (SQLite in-memory)
- Server-rendered Blade throughout (auth pages and admin UI alike) — no frontend build step, no Node dependency

## Install
```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure PostgreSQL in `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=flagforge
DB_USERNAME=postgres
DB_PASSWORD=
```

Run setup:
```bash
php artisan migrate --seed
php artisan serve
```

For production-like local run (recommended):
```bash
php artisan queue:work
php artisan schedule:work
```

Run tests:
```bash
php artisan test
```

## Seeded Data
`php artisan migrate --seed` creates:
- Project: `storefront`
- Environments: `dev`, `staging`, `prod`
- Flags:
  - `search_v2` (disabled)
  - `new_checkout` (25% rollout in prod)
  - `special_banner` (target override for `user-123`)
- Segments:
  - `beta-testers`
  - `vip-customers`
- Demo users:
  - `admin@flagforge.local` / `password`
  - `editor@flagforge.local` / `password`
  - `viewer@flagforge.local` / `password`
- 1 seeded API key (printed once in terminal during seeding)

## Create API Key (Admin UI)
1. Login to `/login` as admin user.
2. Go to project -> `API Keys`.
3. Create key (shown once).

## Evaluate API
Endpoint:
`POST /api/v1/evaluate`

Headers:
`X-API-Key: <your_key>`

Body:
```json
{
  "environment": "prod",
  "user": { "key": "user-123" },
  "flags": ["new_checkout", "search_v2"]
}
```

Example:
```bash
curl -X POST http://127.0.0.1:8000/api/v1/evaluate \
  -H "Content-Type: application/json" \
  -H "X-API-Key: YOUR_KEY" \
  -d "{\"environment\":\"prod\",\"user\":{\"key\":\"user-123\"},\"flags\":[\"new_checkout\",\"search_v2\"]}"
```

Response:
```json
{
  "results": {
    "new_checkout": { "value": true, "reason": "ROLLOUT_25" },
    "search_v2": { "value": false, "reason": "DISABLED" }
  },
  "meta": {
    "config_version": 1,
    "environment": "prod",
    "project": "storefront"
  }
}
```

`value` is a boolean for `BOOLEAN` flags. For `STRING` flags it's the selected variant (or `null`/the configured default when disabled or archived), e.g. `{"payment_provider": {"value": "klarna", "reason": "ROLLOUT_VARIANT:klarna"}}`. `STRING` flags support the same targeting layers as boolean ones (per-user targets, segment rules, conditions) - each override just returns a specific variant instead of true/false, and a weighted rollout across variants replaces the single on/off percentage.

## Release Workflow
- Admin edits are written to `draft` config for an environment.
- Use `Publish` on project page per environment to move `draft -> published`.
- Client API always evaluates `published`.
- Admin "Test Evaluate" supports `mode=draft|published` for what-if verification.
- For `prod`, publish requires an explicit publish request and admin approval.
- For `prod`, publish requires multiple admin approvals (default 2).
- Each publish stores a snapshot; snapshots can be rolled back from the project view.

Configure approval behavior:
```env
FLAGFORGE_PROD_REQUIRED_APPROVALS=2
FLAGFORGE_APPROVAL_WEBHOOK_URL=https://hooks.slack.com/services/...
FLAGFORGE_AUDIT_RETENTION_DAYS=180
FLAGFORGE_AUDIT_SIEM_ENABLED=false
FLAGFORGE_EVAL_P95_SLO_MS=50
FLAGFORGE_WARM_ON_CACHE_MISS=true
```

Recommended for scale/performance:
```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
```

## Operations Commands
```bash
# Execute due scheduled releases
php artisan flagforge:release:run-scheduled

# Warm compiled cache (all projects/envs, both stages by default)
php artisan flagforge:cache:warm
php artisan flagforge:cache:warm --project=storefront --environment=prod --stage=published

# Run local eval benchmark and enforce p95 SLO < 50ms
php artisan flagforge:benchmark:evaluate --project=storefront --environment=prod --iterations=300

# Prune old audit logs (or rely on scheduler)
php artisan flagforge:audit:prune --days=180

# Verify immutable audit checksum chain
php artisan flagforge:audit:verify-chain
```

## k6 Load Test
Prerequisite: install k6.
```bash
FLAGFORGE_BASE_URL=http://127.0.0.1:8000 \
FLAGFORGE_API_KEY=YOUR_KEY \
k6 run performance/k6-evaluate.js
```

## Security / Compliance
- High-risk operations require break-glass confirmation (`break_glass=CONFIRM`):
  - Final production approval
  - Production rollback
  - API key revoke
- Governance policy is configurable per environment from project page.
- Critical-flag publish requests record `includes_critical_changes` and enforce two-person approval when policy requires it.
- Audit logs can be exported from `/admin/audit-logs` as JSONL/CSV.
- Optional SIEM stream writes structured audit events to `storage/logs/siem-*.log`.
- Release lineage is visible in project page (`Release Lineage`) for traceability.

## SDK
- PHP SDK file: `sdk/php/FlagForgeClient.php`
- Usage example: `sdk/php/README.md`
- JS SDK (no build step, single file): `public/sdk/flagforge.js`, served directly from any running instance.
```html
<script src="https://your-flagforge-instance.example.com/sdk/flagforge.js"></script>
<script>
  const client = new FlagForge.Client({
    apiKey: 'ff_your_api_key',
    baseUrl: 'https://your-flagforge-instance.example.com',
  });

  const results = await client.evaluate('prod', 'user-123', ['new_checkout']);
  if (results.new_checkout.value) {
    // ...
  }
</script>
```

## Webhooks
Register a URL per project (`Project → Webhooks` in the admin UI) to get notified when a published config changes, instead of polling `/v1/config`. FlagForge fires a signed POST on publish (direct, approved, or scheduled) and rollback:
```
POST https://your-app.example.com/webhooks/flagforge
X-FlagForge-Event: environment.published
X-FlagForge-Signature: sha256=<hmac-sha256 of the raw body, keyed with the endpoint's secret>

{"event": "environment.published", "project": "storefront", "environment": "prod", "version": 4, "occurred_at": "2026-08-25T12:00:00+00:00"}
```
Verify the signature server-side with `hash_hmac('sha256', $rawBody, $secret)` before trusting the payload. Delivery is queued (`DeliverWebhookJob`, 3 attempts with backoff) and logged per endpoint in the admin UI.

## Notes / Assumptions
- `BOOLEAN` and `STRING` (weighted multivariate) flag types are implemented.
- Segment conflict resolution is deterministic by `priority` (lowest wins), then by rule id.
- API validation errors return:
```json
{ "error": { "code": "VALIDATION_ERROR", "message": "...", "details": [] } }
```

## Images and license

The code is MIT-licensed (see [LICENSE](LICENSE)). The photos on the auth pages, project list/page, status page and empty states are from Unsplash under the [Unsplash License](https://unsplash.com/license) and are not covered by the MIT license; credits are in [docs/IMAGE_CREDITS.md](docs/IMAGE_CREDITS.md). Every photo is stored as WebP at the size it's shown (22 files, under 1 MB in total) and picked through `App\Support\Imagery`: each project keeps a cover from a pool of eight, and the auth hero rotates daily.
