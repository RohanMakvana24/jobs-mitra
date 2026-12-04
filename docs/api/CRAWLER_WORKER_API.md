# Crawler worker API

The Laravel worker API is under `/api/v1/internal/crawler`. It accepts a dedicated bearer token of at least 32 characters from `CRAWLER_WORKER_TOKEN`. Keep this token in the Laravel and worker runtime configuration, never in frontend code. Replace the configured value and restart or reload both services to revoke a token. Both claim and completion require `CRAWLER_EXECUTION_ENABLED=true`. Configuration responses and claims are private and uncached.

| Method | Path | Behavior |
| --- | --- | --- |
| GET | `/config` | Returns schema version, execution state and supported adapter IDs |
| POST | `/claim` | Returns the next eligible endpoint with a 180-second lease or null |
| POST | `/tasks/{id}/complete` | Accepts a current lease and discoveries or a safe error code |

A claim includes the task, source and endpoint IDs, configuration version, the single approved URL, exact domain allowlist, parser configuration, request delay, request timeout and response size bounds. Claiming uses one transactional source lock with a single active lease per source. The scheduler uses interval schedules and respects pause, maintenance, review scope and review expiration. Source configuration changes invalidate existing leases.

Completion takes `lease_token` and up to 200 items with `url`, optional `title` and `kind`. URLs outside the approved hostnames are discarded. Repeating an accepted completion does not duplicate discoveries. An optional `error` reports a failed attempt. Transient errors back off, and `retry_after_seconds` can extend the delay. Robots denial and forbidden or unauthorized HTTP results block the source pending administrative action.

Raw discoveries retain one row per normalized URL and source, with metadata snapshots for distinct title, kind and URL combinations. This endpoint neither writes to the recruitment aggregate nor publishes data. Binary document storage and document extraction require a separate stage.
