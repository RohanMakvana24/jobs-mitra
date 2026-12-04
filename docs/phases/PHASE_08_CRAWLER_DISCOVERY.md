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

Live external sources and Redis worker restarts remain unverified. PDF download and isolated text extraction, byte-level change detection, Playwright integration, nested pagination, historical backfill checkpoints, provider-independent extraction job enqueueing, source testing playground and deeper source health analytics are outstanding. This increment leaves both execution gates disabled in the normal preview and has no AI integration.

## Verification

The isolated MySQL acceptance flow created and reviewed a fictional source, activated it on a temporary test API instance, rejected an unauthenticated claim, and passed a mocked HTML response through the Python worker and actual Laravel claim and completion endpoints. The stored run reported one discovery. The fixture source was disabled at the end. No external website was contacted.

Laravel passed 67 tests and 336 assertions, and Pint passed. Python passed 20 tests, Ruff and mypy. Next.js lint, typecheck and production build passed. Chromium verified crawl runs, queue, failure events, run detail and mobile layout. Screenshots are in `.local/phase08/`.

### OJAS browser reader

The OJAS reader can select a department on an operator-provided Playwright page, wait for its advertisement table, and return deduplicated advertisement numbers, titles, deadlines and fees as displayed. Chromium verification uses an offline fixture. The reader is separate from the scheduled worker and does not persist or publish records. Live verification remains open because the source policy request returned a block page and the existing browser tab was unavailable to automation.

### OJAS manual capture in the admin workspace

The source's Discovered Items tab lists stored crawler discoveries and manual captures. An admin with source configuration permission can import a selected department's OJAS advertisement table from clipboard HTML or a saved HTML file. The import records advertisement number, title, deadline and fees as provided, deduplicates by source, department and advertisement number, and preserves snapshots when rows change. Manual captures do not create a crawl run or a public recruitment.

### FreeJobAlert RSS pilot (active registry)

The active registry now holds a single source, `freejobalert`, configured through `FreeJobAlertRssSeeder`. It is an `unofficial` discovery source with one enabled endpoint, `https://www.freejobalert.com/feed/`, adapter `rss`, schedule `interval`, interval `60` minutes, honest identity `JobsMitraBot/1.0`, and allowed host `www.freejobalert.com`. The endpoint is covered by `CRAWLER_PUBLIC_RSS_URLS`, so it runs without a manual permission-review record while keeping robots, exact-host and rate-limit enforcement.

On 2026-12-04 the guarded `sources:prune` command removed the six previously seeded organisation sources after writing a JSON backup, and the RSS seeder created the FreeJobAlert source and endpoint. One live worker pass settled a single crawl run and stored 100 `discovered_items`, every URL on `www.freejobalert.com`, with zero crawl errors. No recruitment was created and no job was published.

Continuous Celery Beat scheduling, other public sources, adversarial live redirect/DNS checks and byte-level change detection remain unverified.
