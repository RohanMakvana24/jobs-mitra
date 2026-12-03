# JobsMitra

The frontend design system is documented in [docs/design](docs/design/DESIGN_SYSTEM.md). Open `/dev/design-system` on the Next.js development server to try the components.

Gujarat recruitment intelligence monorepo. Phase 01 establishes Next.js, Laravel REST API, and a disabled Python automation engine. Phase 02 adds the MySQL business data foundation.

## Local setup

Copy each service's `.env.example` to `.env` and configure MySQL and Redis. Never commit real credentials. `frontend`: `corepack pnpm install`, `corepack pnpm dev`. `backend`: `composer install`, `php artisan serve --host=127.0.0.1 --port=8000`. `crawler`: Python 3.12+, `python -m venv .venv`, install `.[dev]`, run `jobsmitra-diagnose`. Visit http://localhost:3000 and http://localhost:8000/api/v1/health. `/api/v1/ready` reports database and Redis availability without connection details.

Ubuntu/WSL helper scripts live under `scripts/`; use `bash scripts/development/dev.sh` from the root. Business schema migration requires configured MySQL. Demo fixtures are fictional and never seed automatically in production. See the phase reports for actual results and unresolved Redis/MySQL 8 checks.
