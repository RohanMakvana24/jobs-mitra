# Phase 08 · Automated crawling and discovery

Status is partially implemented. The Phase 08 worker can process one approved GET listing through the existing JobsMitra configuration and crawl tables.

## Implemented

- Laravel leases due endpoints, serializes claims per source, supports configuration revisions, and retries transient failures with bounded delay. An incremental migration adds due timestamps, lease state, discovery metadata and snapshots.
- A dedicated service credential and separate execution gate protect the internal API. Approved current reviews and explicitly enabled endpoints are required for claim and completion.
- Python uses Celery Beat to poll only when enabled. Supported single-page adapters cover HTML listings, tables, CSS selectors, RSS/Atom, XML sitemap links and public JSON. PDF links are identified as document candidates.
- The transport restricts requests to exact approved hostnames, pins checked DNS results, revalidates redirects, checks robots policy and limits request and response sizes. External requests carry only the public crawler identity. Tests use mocks and fixtures.
- Laravel stores raw URL, title and kind with URL deduplication and metadata change snapshots. The worker does not write recruitment tables. The admin workspace reads real crawl runs, queue state and failures.

## Remaining acceptance criteria

The published RSS pilot supports exact HTTPS feed URLs configured in `CRAWLER_PUBLIC_RSS_URLS`. An enabled RSS endpoint on that list can run at an interval of at least 60 minutes without a manual review record. Any recorded review continues to control that source. The worker still checks robots policy and destination restrictions before fetching. This setting is empty by default.

In the local Admin preview, a one-shot worker run fetched the published Maru Gujarat RSS feed and stored 10 candidate entries. The entries were verified in the source's Discovered Items tab. The pilot does not verify recruitment facts or publish jobs. Continuous scheduling and eligibility for other public sources remain to be verified.

PDF download and isolated text extraction, byte-level change detection, Playwright integration, nested pagination, historical backfill checkpoints, provider-independent extraction job enqueueing, source testing playground and deeper source health analytics are outstanding. Execution is gated and disabled by default.

## Verification

The isolated MySQL acceptance flow created and reviewed a fictional source, activated it on a temporary test API instance, rejected an unauthenticated claim, and passed a mocked HTML response through the Python worker and actual Laravel claim and completion endpoints. The stored run reported one discovery. The fixture source was disabled at the end. No external website was contacted.

Laravel passed 67 tests and 336 assertions, and Pint passed. Python passed 20 tests, Ruff and mypy. Next.js lint, typecheck and production build passed. Chromium verified crawl runs, queue, failure events, run detail and mobile layout. Screenshots are in `.local/phase08/`.

### OJAS browser reader

The OJAS reader can select a department on an operator-provided Playwright page, wait for its advertisement table, and return deduplicated advertisement numbers, titles, deadlines and fees as displayed. Chromium verification uses an offline fixture. The reader is separate from the scheduled worker and does not persist or publish records. Live verification remains open because the source policy request returned a block page and the existing browser tab was unavailable to automation.

### OJAS manual capture in the admin workspace

The source's Discovered Items tab lists stored crawler discoveries and manual captures. An admin with source configuration permission can import a selected department's OJAS advertisement table from clipboard HTML or a saved HTML file. The import records advertisement number, title, deadline and fees as provided, deduplicates by source, department and advertisement number, and preserves snapshots when rows change. Manual captures do not create a crawl run or a public recruitment.

### FreeJobAlert RSS pilot

The base registry includes `freejobalert`, configured through `FreeJobAlertRssSeeder`. It is an `unofficial` discovery source with one enabled endpoint, `https://www.freejobalert.com/feed/`, adapter `rss`, schedule `interval`, interval `60` minutes, honest identity `JobsMitraBot/1.0`, and allowed host `www.freejobalert.com`. The endpoint is covered by `CRAWLER_PUBLIC_RSS_URLS`, so it runs without a manual permission-review record while keeping robots, exact-host and rate-limit enforcement.

On 2026-12-04 the guarded `sources:prune` command removed the six previously seeded organisation sources after writing a JSON backup, and the RSS seeder created the FreeJobAlert source and endpoint. One live worker pass settled a single crawl run and stored 100 `discovered_items`, every URL on `www.freejobalert.com`, with zero crawl errors. No recruitment was created and no job was published.

The Gujarat listing advertises the same All India feed. The worker now scopes this feed to recognized Gujarat recruiters using the title and, for acronyms, the expanded issuer name in the description. A live fetch through the worker transport yielded 100 candidates, of which 5 matched the Gujarat rule. This rule can miss entries whose descriptions omit the issuer or whose recruiter is absent from the allowlist. Existing historical discoveries are preserved.

The acceptance check replayed the captured RSS through Celery Beat, Redis, the Python worker, Laravel, and a separate MySQL 8 schema. The first scheduled run stored 5 items and 5 snapshots. After a worker restart, the next poll left an active lease alone. Advancing its expiry in the test let the following poll reclaim the same task on attempt two. The second completed run left the original 5 items and 5 snapshots, with zero crawl errors and zero recruitments. This check used the normal Beat polling interval and advanced the endpoint due time and lease expiry in the isolated database. Continuous production scheduling remains unverified.

### Maru Gujarat category intake

The optional Maru Gujarat source uses ten public category RSS endpoints. The worker keeps one discovery per source and normalized URL, and links it to every endpoint where it appears. Discovered Items can filter by category while retaining the full category list on each record.

A local MySQL 8 run with the standard crawler transport completed all ten feeds with zero errors. It stored 90 unique discoveries and 96 category memberships. No recruitments were published. The feeds contain recent listings and updates. Historical coverage and official verification remain open.

### Run an eligible crawl from Admin

Open a source's Overview and choose **Run crawl now** under Configuration actions. This action requires the source activation permission and the global crawler execution setting. It queues one manual run per eligible due endpoint. Endpoint schedules, permission reviews, pauses and retry windows still apply. Repeated clicks reuse the outstanding work by skipping endpoints that already have a pending or running task. The existing crawler worker claims the queued runs, and **Crawl Runs** shows their progress.
