# FreeJobAlert-Only RSS Ingestion Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reduce the source registry to a single FreeJobAlert source and ingest its public RSS articles into `discovered_items` as read-only discovery records.

**Architecture:** Keep the existing Laravel-owned lease queue and Python worker. Registry seeders stop creating the six organisation-based sources; a guarded pruner removes them from the current database. A dedicated idempotent seeder configures `freejobalert` as an enabled single-endpoint RSS source covered by `CRAWLER_PUBLIC_RSS_URLS`, so it needs no manual permission review. The worker stores only discovered items; it never writes recruitment tables or publishes jobs.

**Tech Stack:** Laravel 11 (PHP 8.3), MySQL/MariaDB, Redis, Python 3.12 + Celery + httpx, Next.js admin.

**Spec:** `docs/phases/PHASE_08_CRAWLER_DISCOVERY.md`, `docs/crawler/NETWORK_SECURITY.md`, `docs/crawler/SOURCE_PERMISSION_POLICY.md`, `docs/crawler/SOURCE_CONFIGURATION_SCHEMA.md`

## Global Constraints

- Never introduce Docker or a direct Gemini integration. No AI is used by this plan.
- Treat crawler content as untrusted and never fabricate recruitment facts.
- Aggregator content is a discovery input only. No public recruitment or job is created from this plan.
- Keep robots.txt checks, exact approved hostnames, redirect revalidation and response-size limits unchanged.
- Honest crawler identity (`JobsMitraBot/1.0`); never spoof a browser user agent or bypass blocks.
- Store timestamps in UTC, display in Asia/Kolkata.
- Never delete or reset the database. Back up affected rows, guard deletion on empty child tables, and use idempotent seeders.
- Do not seed demo/production master data changes beyond the source registry.
- This is Phase 08 scope only. Public blog pages (Phase 13) are out of scope.
- Live execution stays gated by `CRAWLER_EXECUTION_ENABLED`; enable it only in local `.env`, leave `.env.example` default `false`.
- Minimum RSS interval is `60` minutes (`PublicRss::MINIMUM_INTERVAL`).

## Decisions Locked

1. Hard-delete the six existing sources (`gpsc`, `gsssb`, `gpssb`, `gujarat-police`, `gujarat-high-court`, `state-examination-board`) only after a JSON backup and only if every `source_id` referencing table is empty for them. A guarded pruner enforces this; otherwise it aborts.
2. The only remaining source is `freejobalert` (`unofficial`, `trust_level = unverified_discovery`).
3. Official sources are removed from seeders now; they can be reintroduced later through Phase 06 with a proper review record.
4. The FreeJobAlert endpoint is its official RSS feed `https://www.freejobalert.com/feed/` (verified: HTTP 200 `text/xml`, `robots.txt` allows `/`).
5. `freejobalert` is activated through the public-RSS bypass, not a permission-review record.

## Review Focus

- Crawling a host outside `allowed_domains` must fail before any request.
- A permission-review expiry or a non-allowlisted review must not silently let a non-RSS source run.
- Re-running seeders or the pruner must never duplicate rows or delete `freejobalert`.
- Deleting a source with any child row must abort and change nothing.
- The worker must never write `recruitments`, `recruitment_updates` or public records.

---

### Task 1: Guarded source pruner

**Files:**
- Create: `backend/app/Support/Sources/SourcePruner.php`
- Create: `backend/app/Console/Commands/PruneSourcesCommand.php`
- Test: `backend/tests/Feature/SourcePrunerTest.php`

**Interfaces:**
- Consumes: tables `sources` and the referencing tables `crawl_runs`, `discovered_items`, `document_source_links`, `historical_backfill_runs`, `recruitment_source_links`, `source_crawl_configs`, `source_endpoints`, `source_sync_states`, `verification_evidence`.
- Produces: `SourcePruner::prune(array $keepSlugs, string $backupDir): array` returning `['kept' => string[], 'deleted' => int, 'backup' => string]`; artisan signature `sources:prune {--keep=freejobalert} {--force}`.

- [ ] **Step 1: Write the failing tests**

```php
<?php

namespace Tests\Feature;

use App\Support\Sources\SourcePruner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class SourcePrunerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Artisan::call('migrate');
    }

    public function test_it_keeps_the_named_source_and_deletes_others_with_a_backup(): void
    {
        $keep = DB::table('sources')->insertGetId(['slug' => 'freejobalert', 'name' => 'FreeJobAlert', 'base_url' => 'https://www.freejobalert.com/', 'source_type' => 'unofficial']);
        DB::table('sources')->insert(['slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/', 'source_type' => 'official']);

        $result = app(SourcePruner::class)->prune(['freejobalert'], storage_path('app/test-backups'));

        $this->assertSame(1, $result['deleted']);
        $this->assertDatabaseCount('sources', 1);
        $this->assertDatabaseHas('sources', ['id' => $keep, 'slug' => 'freejobalert']);
        $this->assertFileExists($result['backup']);
    }

    public function test_it_aborts_and_deletes_nothing_when_a_child_row_exists(): void
    {
        $doomed = DB::table('sources')->insertGetId(['slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/', 'source_type' => 'official']);
        DB::table('source_endpoints')->insert(['source_id' => $doomed, 'endpoint_type' => 'listing', 'url' => 'https://ojas.gujarat.gov.in/', 'url_hash' => hash('sha256', 'https://ojas.gujarat.gov.in/')]);

        try {
            app(SourcePruner::class)->prune(['freejobalert'], storage_path('app/test-backups'));
            $this->fail('Expected the pruner to abort.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('source_endpoints', $exception->getMessage());
        }

        $this->assertDatabaseCount('sources', 1);
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `cd backend && php artisan test --filter=SourcePrunerTest`
Expected: FAIL — `App\Support\Sources\SourcePruner` not found.

- [ ] **Step 3: Implement the pruner**

In `SourcePruner::prune`, wrap everything in `DB::transaction`. Resolve target ids with `sources.slug NOT IN keepSlugs`; throw if `keepSlugs` is empty. For each referencing table, `exists()` with `whereIn('source_id', $ids)` and throw `RuntimeException("Cannot delete sources with rows in {$table}.")`. Write `json_encode` of the target `sources` rows plus `removed_at` UTC to `{$backupDir}/sources-<Ymd_His>.json`, creating the directory with `File::ensureDirectoryExists`. Then `delete()`; return the interface array.

In `PruneSourcesCommand`, default `--keep` to `freejobalert`, parse it as a comma list, refuse when `app()->environment('production')` and `--force` is absent, call the pruner, and `$this->info` the kept/deleted/backup result.

- [ ] **Step 4: Run tests to verify they pass**

Run: `cd backend && php artisan test --filter=SourcePrunerTest`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add backend/app/Support/Sources/SourcePruner.php backend/app/Console/Commands/PruneSourcesCommand.php backend/tests/Feature/SourcePrunerTest.php
git commit -m "feat: add guarded source registry pruner"
```

---

### Task 2: Registry seeders reduced to FreeJobAlert

**Files:**
- Modify: `backend/database/seeders/MasterDataSeeder.php:63-66` (remove the `sources` insert inside the organisations loop; keep `organizations`)
- Modify: `backend/database/seeders/SourceRegistrySeeder.php` (single `freejobalert` entry)
- Modify: `backend/tests/Feature/SourceDiscoveryTest.php:20` (insert its own source instead of relying on seeded `ojas`)
- Test: `backend/tests/Feature/SourceRegistrySeederTest.php` (create)

**Interfaces:**
- Consumes: `SourceUrl::normalize()`.
- Produces: after `MasterDataSeeder`, `sources` contains exactly one row: `slug = freejobalert`, `is_enabled = false`, `source_type = unofficial`, `trust_level = unverified_discovery`, `verification_status = unreviewed`, `permission_status = pending_review`, `robots_review_status = allowed`, `terms_review_status = unreviewed`.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use Database\Seeders\MasterDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SourceRegistrySeederTest extends TestCase
{
    public function test_master_data_seeds_only_freejobalert_as_a_source(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Artisan::call('migrate');
        $this->seed(MasterDataSeeder::class);

        $this->assertDatabaseCount('sources', 1);
        $this->assertDatabaseHas('sources', [
            'slug' => 'freejobalert',
            'source_type' => 'unofficial',
            'trust_level' => 'unverified_discovery',
            'is_enabled' => false,
        ]);
        $this->assertDatabaseCount('source_endpoints', 0);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `cd backend && php artisan test --filter=SourceRegistrySeederTest`
Expected: FAIL — `sources` count is 6/7, not 1.

- [ ] **Step 3: Reduce the seeders**

In `MasterDataSeeder`, keep the `organizations` `insertOrIgnore` but delete the adjacent `sources` `insertOrIgnore` line. In `SourceRegistrySeeder`, replace the `$entries` array with one row and the same `insertOrIgnore`/targeted-update pattern:

```php
['freejobalert', 'FreeJobAlert', 'https://www.freejobalert.com/', 'unofficial', null, null],
```

Set `trust_level` to `unverified_discovery` for the unofficial type, `robots_review_status` to `allowed` (evidence: `https://www.freejobalert.com/robots.txt` allows `/`), and leave `terms_review_status` as `unreviewed`. Write `normalized_base_hash` from `SourceUrl::normalize`.

In `SourceDiscoveryTest`, replace the seeded lookup with an explicit fixture row:

```php
$source = DB::table('sources')->insertGetId([
    'slug' => 'ojas', 'name' => 'OJAS', 'base_url' => 'https://ojas.gujarat.gov.in/',
    'source_type' => 'official', 'created_at' => now(), 'updated_at' => now(),
]);
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `cd backend && php artisan test --filter='SourceRegistrySeederTest|SourceDiscoveryTest'`
Expected: PASS.

- [ ] **Step 5: Run the affected suite**

Run: `cd backend && php artisan test`
Expected: PASS. Fix any fixture that assumed six organisation sources; do not weaken assertions.

- [ ] **Step 6: Commit**

```bash
git add backend/database/seeders/MasterDataSeeder.php backend/database/seeders/SourceRegistrySeeder.php backend/tests/Feature/SourceDiscoveryTest.php backend/tests/Feature/SourceRegistrySeederTest.php
git commit -m "refactor: seed FreeJobAlert as the only source"
```

---

### Task 3: FreeJobAlert RSS configuration seeder

**Files:**
- Create: `backend/database/seeders/FreeJobAlertRssSeeder.php`
- Modify: `backend/database/seeders/DatabaseSeeder.php` (call `FreeJobAlertRssSeeder` after `MasterDataSeeder`)
- Test: `backend/tests/Feature/FreeJobAlertRssSeederTest.php` (create)

**Interfaces:**
- Consumes: `SourceConfiguration::storeConfig()`, `SourceConfiguration::saveEndpoint()`, `SourceAdapterRegistry`, `SourceUrl`.
- Produces: enabled source `freejobalert` with one config and one endpoint (`https://www.freejobalert.com/feed/`, adapter `rss`, interval `60`). Idempotent across repeated runs.

- [ ] **Step 1: Write the failing test**

```php
<?php

namespace Tests\Feature;

use App\Support\Crawler\PublicRss;
use Database\Seeders\FreeJobAlertRssSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FreeJobAlertRssSeederTest extends TestCase
{
    public function test_it_configures_and_enables_one_idempotent_rss_source(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'crawler_worker.public_rss_urls' => ['https://www.freejobalert.com/feed/']]);
        Artisan::call('migrate');
        $this->seed(FreeJobAlertRssSeeder::class);
        $this->seed(FreeJobAlertRssSeeder::class);

        $this->assertDatabaseCount('sources', 1);
        $this->assertDatabaseCount('source_crawl_configs', 1);
        $this->assertDatabaseCount('source_endpoints', 1);

        $source = DB::table('sources')->where('slug', 'freejobalert')->first();
        $this->assertSame(1, (int) $source->is_enabled);
        $this->assertSame('enabled', $source->operational_status);
        $this->assertSame('valid', $source->configuration_status);
        $this->assertSame(1, (int) $source->config_version);

        $config = DB::table('source_crawl_configs')->where('source_id', $source->id)->first();
        $this->assertSame('rss', $config->parser_adapter);
        $this->assertSame('GET', $config->request_method);
        $this->assertSame('interval', $config->schedule_mode);
        $this->assertSame(60, (int) $config->interval_minutes);
        $this->assertSame(['www.freejobalert.com'], json_decode($config->allowed_domains, true));

        $endpoint = DB::table('source_endpoints')->where('source_id', $source->id)->first();
        $this->assertSame('https://www.freejobalert.com/feed/', $endpoint->url);
        $this->assertSame('rss', $endpoint->parser_adapter);
        $this->assertSame(1, (int) $endpoint->is_enabled);
        $this->assertTrue(PublicRss::eligible($endpoint->url, $endpoint->parser_adapter, null, 60));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `cd backend && php artisan test --filter=FreeJobAlertRssSeederTest`
Expected: FAIL — `Database\Seeders\FreeJobAlertRssSeeder` not found.

- [ ] **Step 3: Implement the seeder**

Use `DB::table('sources')->upsert()` on `slug` with these exact values:

```
name=FreeJobAlert | slug=freejobalert | base_url=https://www.freejobalert.com/ 
source_type=unofficial | language=en | verification_status=unreviewed 
permission_status=pending_review | robots_review_status=allowed | terms_review_status=unreviewed 
trust_level=unverified_discovery | normalized_base_hash=hash('sha256', SourceUrl::normalize(base_url)) 
is_enabled=1 | operational_status=enabled | configuration_status=valid | config_version=1
```

Then call `storeConfig($id, [...])` with:

```
adapter=rss | request_method=GET | schedule_mode=interval | interval_minutes=60
request_timeout_seconds=30 | max_retries=2 | max_concurrency=1 | max_pages_per_run=1
max_documents_per_run=20 | request_delay_ms=2000 | jitter_seconds=30
allowed_domains=['www.freejobalert.com'] | max_response_bytes=1048576 | max_document_bytes=10485760
parser=['pagination' => ['type' => 'none']]
```

Then call `saveEndpoint($id, ['name' => 'FreeJobAlert RSS', 'url' => 'https://www.freejobalert.com/feed/', 'endpoint_type' => 'feed', 'adapter' => 'rss', 'content_format' => 'rss', 'is_enabled' => true, 'priority' => 10, 'interval_minutes' => 60, 'parser' => ['pagination' => ['type' => 'none']]])`. Resolve the source id by slug first so repeated runs update in place.

Add `$this->call(FreeJobAlertRssSeeder::class);` to `DatabaseSeeder::run()` after `MasterDataSeeder`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `cd backend && php artisan test --filter=FreeJobAlertRssSeederTest`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add backend/database/seeders/FreeJobAlertRssSeeder.php backend/database/seeders/DatabaseSeeder.php backend/tests/Feature/FreeJobAlertRssSeederTest.php
git commit -m "feat: configure FreeJobAlert RSS source"
```

---

### Task 4: Environment and worker credential wiring

**Files:**
- Modify: `backend/.env.example`
- Modify: `backend/.env` (local only, gitignored)
- Modify: `crawler/.env.example`
- Create: `crawler/.env` (local only, gitignored)

**Interfaces:**
- Produces: Laravel `CRAWLER_PUBLIC_RSS_URLS`, `CRAWLER_EXECUTION_ENABLED`, `CRAWLER_WORKER_TOKEN`; crawler `LARAVEL_INTERNAL_API_KEY` equal to the worker token, `CRAWLER_ENABLED=true`, `LARAVEL_API_URL` pointing at the running API.

- [ ] **Step 1: Document defaults in examples**

In `backend/.env.example` set:

```
CRAWLER_PUBLIC_RSS_URLS=https://www.freejobalert.com/feed/
CRAWLER_EXECUTION_ENABLED=false
CRAWLER_WORKER_TOKEN=
```

In `crawler/.env.example` set `LARAVEL_API_URL=http://127.0.0.1:8000/api/v1`, `LARAVEL_INTERNAL_API_KEY=`, `CRAWLER_ENABLED=true`, and keep `CRAWLER_USER_AGENT=JobsMitraBot/1.0`.

- [ ] **Step 2: Generate a shared token and write local env**

Run: `openssl rand -hex 32`. Put the same value in `backend/.env` as `CRAWLER_WORKER_TOKEN=<value>` and in `crawler/.env` as `LARAVEL_INTERNAL_API_KEY=<value>`. Set `CRAWLER_PUBLIC_RSS_URLS=https://www.freejobalert.com/feed/` and `CRAWLER_EXECUTION_ENABLED=true` in `backend/.env`. In `crawler/.env` set `APP_ENV=local`, `CRAWLER_ENABLED=true`, `CRAWLER_USER_AGENT=JobsMitraBot/1.0`.

- [ ] **Step 3: Verify the gate**

Run: `cd backend && php artisan config:clear && php artisan tinker --execute="echo json_encode([config('crawler_worker.public_rss_urls'), config('crawler_worker.execution_enabled'), strlen(config('crawler_worker.token'))]);"`
Expected: the feed URL, `true`, and a length of `64`.

- [ ] **Step 4: Verify the internal API auth**

Run: `curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8000/api/v1/internal/crawler/config`
Expected: `401`.

Run: `curl -s -H "Authorization: Bearer <token>" http://127.0.0.1:8000/api/v1/internal/crawler/config`
Expected: `{"success":true,"data":{"schema_version":1,"execution_enabled":true,...}}`.

- [ ] **Step 5: Verify the crawler reads its settings**

Run: `cd crawler && .venv/bin/python -c "from jobsmitra_crawler.config.settings import Settings; s=Settings(); print(s.laravel_api_url, len(s.laravel_internal_api_key), s.crawler_enabled, s.crawler_user_agent)"`
Expected: `http://127.0.0.1:8000/api/v1 64 True JobsMitraBot/1.0`.

- [ ] **Step 6: Commit examples only**

```bash
git add backend/.env.example crawler/.env.example
git commit -m "docs: document FreeJobAlert RSS worker settings"
```

Do not commit `backend/.env` or `crawler/.env`.

---

### Task 5: Apply migrations, prune, seed and verify end-to-end

**Files:**
- No source files; operational run against the existing local database.

**Interfaces:**
- Consumes: Task 1 pruner, Task 3 seeder, Task 4 credentials, pending migrations `2026_12_04_000003`, `..._000004`, `..._000005`.

- [ ] **Step 1: Confirm the pending migrations are additive**

Run: `cd backend && php artisan migrate:status`
Expected: `2026_12_04_000003`, `..._000004`, `..._000005` are Pending. Re-read the three migration files; do not run any `migrate:fresh`, `db:wipe` or rollback.

- [ ] **Step 2: Run migrations**

Run: `cd backend && php artisan migrate --force`
Expected: three migrations report `DONE`; no existing table is dropped.

- [ ] **Step 3: Prune the registry to FreeJobAlert only**

Run: `cd backend && php artisan sources:prune --keep=freejobalert --force`
Expected: one source kept, six deleted, and a backup path printed under `backend/storage/app/source-backups/`. If it aborts naming a child table, stop and report instead of deleting.

- [ ] **Step 4: Seed the RSS configuration**

Run: `cd backend && php artisan db:seed --class=FreeJobAlertRssSeeder --force`
Expected: completes without error.

- [ ] **Step 5: Verify the database state read-only**

Run:

```bash
mysql -S /tmp/jobsmitra-dev.admlrNYX/mysql.sock -u jobsmitra jobsmitra -e "
SELECT slug,is_enabled,operational_status,configuration_status,config_version FROM sources;
SELECT parser_adapter,request_method,schedule_mode,interval_minutes,allowed_domains FROM source_crawl_configs;
SELECT url,parser_adapter,is_enabled,interval_minutes FROM source_endpoints;"
```

Expected: exactly one source `freejobalert` with `is_enabled=1`; one `rss`/`GET`/`interval` config at `60` minutes with `["www.freejobalert.com"]`; one enabled endpoint `https://www.freejobalert.com/feed/`.

- [ ] **Step 6: Run one real ingestion pass**

Run: `cd crawler && .venv/bin/python -c "from jobsmitra_crawler.discovery.worker import poll; from jobsmitra_crawler.config.settings import get_settings; print(poll(get_settings()))"`
Expected: `"discovered"` or `"completed"`; not `"idle"`/`"disabled"`.

- [ ] **Step 7: Verify stored discoveries**

Run:

```bash
mysql -S /tmp/jobsmitra-dev.admlrNYX/mysql.sock -u jobsmitra jobsmitra -e "
SELECT COUNT(*) AS discovered FROM discovered_items;
SELECT COUNT(*) AS recruitments FROM recruitments;
SELECT COUNT(*) AS runs FROM crawl_runs;"
```

Expected: `discovered` is at least `1`; `recruitments = 0`; `runs` increased by one. Confirm every discovered URL is on `www.freejobalert.com`.

- [ ] **Step 8: Verify the host guard**

Run: `cd crawler && .venv/bin/python -m pytest tests/test_discovery.py -q`
Expected: PASS, including the rejected-host test.

- [ ] **Step 9: Rollback note**

If the result is wrong, delete only rows created by this run: the new `crawl_runs` row, its `crawl_tasks`, `crawl_errors` and `discovered_items` linked by `crawl_run_id`. Never drop tables or reset the database. Restore pruned sources from the JSON backup if they are needed again.

---

### Task 6: Update documentation and status

**Files:**
- Modify: `docs/crawler/SOURCE_REGISTRY.md`
- Modify: `docs/crawler/SOURCE_PERMISSION_POLICY.md`
- Modify: `docs/phases/PHASE_08_CRAWLER_DISCOVERY.md`
- Modify: `PROJECT_STATUS.md`

**Interfaces:**
- Consumes: verified results from Task 5.

- [ ] **Step 1: Update the registry doc**

State that the active registry contains only `FreeJobAlert` (`unofficial`, discovery-only), that its RSS feed is `https://www.freejobalert.com/feed/`, and that robots allows `/` with a 60-minute minimum interval.

- [ ] **Step 2: Update the permission policy doc**

Add one paragraph: public RSS endpoints explicitly listed in `CRAWLER_PUBLIC_RSS_URLS` run without a manual review record, but still require exact-host, HTTPS, robots and interval enforcement. All other endpoints still require an approved review.

- [ ] **Step 3: Update the Phase 08 report**

Record the FreeJobAlert RSS pilot: URL, interval, that entries were stored in Discovered Items, and that no recruitment was created. List unverified items: continuous Beat scheduling, other sources, live adversarial checks.

- [ ] **Step 4: Update `PROJECT_STATUS.md`**

Change the Phase 08 line to state the FreeJobAlert RSS discovery flow is configured and locally verified, with remaining acceptance criteria unchanged.

- [ ] **Step 5: Commit**

```bash
git add docs/crawler/SOURCE_REGISTRY.md docs/crawler/SOURCE_PERMISSION_POLICY.md docs/phases/PHASE_08_CRAWLER_DISCOVERY.md PROJECT_STATUS.md
git commit -m "docs: record FreeJobAlert RSS discovery flow"
```

---

### Task 7: Quality gates

**Files:**
- No new files.

- [ ] **Step 1: Backend**

Run: `cd backend && php artisan test && ./vendor/bin/pint --test`
Expected: all tests pass; Pint reports no style issues.

- [ ] **Step 2: Crawler**

Run: `cd crawler && .venv/bin/python -m pytest -q && .venv/bin/ruff check . && .venv/bin/mypy`
Expected: all pass.

- [ ] **Step 3: Frontend**

Run: `cd frontend && npm run lint && npm run typecheck`
Expected: both pass. If the OJAS-specific import branch in `frontend/src/features/admin/registry/source-detail.tsx:740` now references a non-existent source, keep the branch but confirm the admin registry still renders the single FreeJobAlert source. Public blog rendering is not built in this plan.
