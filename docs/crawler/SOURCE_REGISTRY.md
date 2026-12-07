# Source registry

The base registry seeds **FreeJobAlert** (`slug: freejobalert`), an unofficial discovery source. Its public RSS feed is `https://www.freejobalert.com/feed/`. The endpoint runs at a minimum interval of 60 minutes.

The feed covers All India. The worker keeps entries whose title starts with a recognized Gujarat recruiter name, or whose title starts with its acronym and whose description starts with the corresponding Gujarat recruiter name. The rule applies only to this feed. Entries from unlisted recruiters or without clear issuer evidence are skipped. Earlier discovery records remain available in the admin workspace.

The six organisation sources that were previously seeded (`gpsc`, `gsssb`, `gpssb`, `gujarat-police`, `gujarat-high-court`, `state-examination-board`) are no longer part of the active registry. They were removed through the guarded `sources:prune` command, which writes a JSON backup before deleting and refuses to delete a source that still has dependent rows. Official sources can be reintroduced later through Phase 06 source configuration with a proper ownership and permission review.

Ownership evidence and diagnostic permission remain separate concerns. FreeJobAlert runs under the public-RSS path described in the source permission policy, not under an approved review record.

## Maru Gujarat category feeds

`MaruGujaratRssSeeder` provisions one unofficial source with ten RSS endpoints: OJAS Jobs, GPSC, GSSSB, GPSSB, Gujarat Police, Teaching Jobs, Supervisor Instructor, TET, TAT and HTAT. The seeder is opt-in and preserves an existing source configuration on repeat runs.

Add the desired exact HTTPS feed URLs to `CRAWLER_PUBLIC_RSS_URLS` before running `php artisan db:seed --class=MaruGujaratRssSeeder`. The seeder's `FEEDS` keys form the URLs `https://www.marugujarat.in/category/<key>/feed/`. Each endpoint uses a 60-minute minimum interval, the same host allowlist and the standard robots checks. Schedule execution also requires both worker execution gates.

In **Source Registry → Maru Gujarat → Discovered Items**, filter by Category. A URL appearing in multiple feeds has one discovery row with every observed category. These recent-feed entries include recruitment notices, call letters, results and exam updates. Historical archives and official recruitment verification are outside this intake.
