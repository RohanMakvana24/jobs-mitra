# JobsMitra — handoff for another PC

## Where to resume

- Checkout: `phase-08-freejobalert-rss` (available on `origin`). Baseline checked on 2026-12-04: `a069cc9`.
- In an existing clone, run `git fetch origin` and `git switch phase-08-freejobalert-rss`. If the repository is not cloned yet, clone it first and then switch branches.
- Start with [AGENTS.md](AGENTS.md), [PROJECT_STATUS.md](PROJECT_STATUS.md), [README.md](README.md), and the [Phase 08 report](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md). The project has work through Phase 08, with open items; Phases 09–18 have not started.

## Product decisions

- JobsMitra targets **Gujarat government recruitment**. Use **FreeJobAlert as the only initial discovery source**. No guarantee that it covers every Gujarat vacancy.
- The target is FreeJobAlert's [Gujarat Government Jobs page](https://www.freejobalert.com/gujarat-government-jobs/). It is a web listing, not the configured RSS feed. Its `/feed/` URL returned 404 when checked.
- The public site should organize updates by category: jobs, exam timetable, syllabus and previous papers, call letters, answer keys, results, merit lists, and cutoffs. Each update should link to **one permanent page per recruitment**. Verify deadlines and apply links against official notices before publishing.
- Keep the existing Next.js, Laravel/MySQL/Redis, and Python/Celery stack. No Docker; if AI extraction is implemented in a later approved phase, use OpenRouter free models only. Reply to the owner in Gujarati written in English letters.

## What was verified on the previous PC

- One live crawl of the current **All India** RSS feed (`https://www.freejobalert.com/feed/`) succeeded. Admin Discovered Items showed 100 records, all from FreeJobAlert; the run created zero recruitments and had zero crawl errors.
- Local Super Admin sign-in worked. Inspect **Automation Center → Source Registry → FreeJobAlert → Discovered Items** and **Automation Center → Crawl Runs**. Use the source link in the registry because the database ID can differ on another PC.
- Gujarat-only discovery, recurring scheduling, and the automated pipeline from discoveries to verified public jobs and categorized exam updates are still open.

## Local setup on the new PC

1. Follow [README.md](README.md#local-setup) and the [environment guide](docs/development/ENVIRONMENT.md). Configure local MySQL and Redis and create local environment files from the examples. Start Laravel on port `8000` and the frontend on `3000`, pointing the frontend at the same Laravel instance that uses your development database.
2. Inspect your database target before running incremental migrations. On a fresh local database, run the documented seeders. Use the [admin setup](README.md#administration) to create and verify a local Super Admin. `PhaseSixPermissionSeeder` provisions the source permissions needed to open Source Registry and Crawl Runs. Sign in at <http://localhost:3000/admin/login>.
3. Git transfers the code and docs, not the previous PC's database rows, admin account, `.env` files, or worker credentials. Use a separate database backup and restore if you need the exact previous data; otherwise provision a fresh local database. Keep secrets out of Git and out of this handoff.

## Next approved development task

When the owner asks to continue implementation, stay in **Phase 08**: inspect the Gujarat listings and existing adapters, confirm the source permission and robots requirements, and implement Gujarat-only discovery under the existing FreeJobAlert source. Verify that one live run stores Gujarat recruitment listings in Admin, that other-state listings are excluded, and that rerunning does not create duplicates or publish jobs. See the [network security rules](docs/crawler/NETWORK_SECURITY.md) and [source permission policy](docs/crawler/SOURCE_PERMISSION_POLICY.md).

Prompt to use in the new session: “Read `HANDOFF.md` and `AGENTS.md`, check the current Git branch and local setup, and summarize where the project stands before making changes.”
