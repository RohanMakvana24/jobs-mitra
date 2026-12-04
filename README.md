# JobsMitra

The frontend design system is documented in [docs/design](docs/design/DESIGN_SYSTEM.md). Open `/dev/design-system` on the Next.js development server to try the components.

Gujarat recruitment intelligence monorepo. Phase 01 establishes Next.js, Laravel REST API, and a disabled Python automation engine. Phase 02 adds the MySQL business data foundation.

## Local setup

Copy each service's `.env.example` to `.env` and configure MySQL and Redis. Never commit real credentials. `frontend`: `corepack pnpm install`, `corepack pnpm dev`. `backend`: `composer install`, `php artisan serve --host=127.0.0.1 --port=8000`. `crawler`: Python 3.12+, `python -m venv .venv`, install `.[dev]`, run `jobsmitra-diagnose`. Visit http://localhost:3000 and http://localhost:8000/api/v1/health. `/api/v1/ready` reports database and Redis availability without connection details.

Ubuntu/WSL helper scripts live under `scripts/`; use `bash scripts/development/dev.sh` from the root. Business schema migration requires configured MySQL. Demo fixtures are fictional and never seed automatically in production. See the phase reports for actual results and unresolved Redis/MySQL 8 checks.

## Administration

After migrating, run `php artisan db:seed --class=AdminPermissionSeeder` on an existing seeded development database. For a fresh database, run the master seeder first. Bootstrap a privileged account with `php artisan jobsmitra:create-admin`, verify its email and open [admin sign-in](http://localhost:3000/admin/login). See the [admin architecture](docs/admin/ADMIN_ARCHITECTURE.md) and [Phase 05 report](docs/phases/PHASE_05_ADMIN_PANEL.md).

Run incremental migrations and the idempotent master seeder to provision Phase 06 reference and source configuration. See the [Phase 06 report](docs/phases/PHASE_06_MASTER_DATA_SOURCE_MANAGEMENT.md).

For the current recruitment workflow and remaining Phase 07 work, see the [Phase 07 report](docs/phases/PHASE_07_RECRUITMENT_LIFECYCLE.md). Run `php artisan db:seed --class=RecruitmentPermissionSeeder` on a previously seeded local database.

Phase 08 provides approval-gated worker leases and raw listing discovery. See the [crawler discovery report](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md) and [worker API contract](docs/api/CRAWLER_CONFIGURATION_API.md).
