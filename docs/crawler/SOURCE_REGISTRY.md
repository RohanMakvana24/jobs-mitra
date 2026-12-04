# Source registry

The active registry contains one source: **FreeJobAlert** (`slug: freejobalert`), an `unofficial` discovery source. Its verified public RSS feed is `https://www.freejobalert.com/feed/`. The site's `robots.txt` allows `/`, the feed responds with valid RSS/XML, and the endpoint runs at a minimum interval of 60 minutes. It is a discovery input only; it never publishes a recruitment or job.

The six organisation sources that were previously seeded (`gpsc`, `gsssb`, `gpssb`, `gujarat-police`, `gujarat-high-court`, `state-examination-board`) are no longer part of the active registry. They were removed through the guarded `sources:prune` command, which writes a JSON backup before deleting and refuses to delete a source that still has dependent rows. Official sources can be reintroduced later through Phase 06 source configuration with a proper ownership and permission review.

Ownership evidence and diagnostic permission remain separate concerns. FreeJobAlert runs under the public-RSS path described in the source permission policy, not under an approved review record.
