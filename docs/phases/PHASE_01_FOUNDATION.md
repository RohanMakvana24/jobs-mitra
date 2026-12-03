# Phase 01: Foundation

## Objective and implementation

Establish a monorepo with a temporary developer-facing Next.js page, Laravel API v1 liveness/readiness endpoints, and a disabled Python crawler/Celery foundation. Root docs, Git ignore rules, CI, Ubuntu/WSL helper scripts, and environment examples were added. Design tokens match the owner-approved values. No real source crawling or AI request was run.

## Created areas

`frontend/src`, `backend/app/Http/Controllers/Api/V1`, `backend/routes/api.php`, `crawler/src/jobsmitra_crawler`, `docs`, `scripts`, `.github/workflows/ci.yml`, and root governance files. The frontend, backend, and crawler each have `.env.example`.

## Installed versions

Node 24.19.0, pnpm 12.25.1 via Corepack, Next.js 16.5.0, React 19.3.1, TypeScript 5.9.3, Tailwind 4.3.3; PHP 8.2.12, Composer 2.11-dev, Laravel 12.75.0, Sanctum 4.5.0, Predis 3.8.0; Python 3.12.10, Scrapy 2.20.0, HTTPX 0.29.0, Playwright 1.65.3, PyMuPDF 1.28.2, Celery 5.7.0, OpenAI SDK 2.54.0, Pytest 9.2.0, Ruff 0.17.6. Exact Python transitive versions are in `crawler/requirements.lock`.

## Architecture and environment

Next.js calls Laravel, Laravel owns business data, Python is independent and will later submit via authenticated internal API. Redis namespaces differ for Laravel and Celery. 9Router variables are present but AI is disabled. Copy `.env.example` files, supply your own MySQL credentials and Redis endpoint, and run `bash scripts/development/dev.sh` on Ubuntu/WSL. This Windows machine has no WSL. `docs/development/ENVIRONMENT.md` describes every variable.

## Commands and actual results

- `corepack pnpm install`, `lint`, `typecheck`, `format:check`, `build`: passed. Next.js development server returned HTTP 200 and displayed Laravel as connected.
- `composer create-project`, Sanctum/Predis install, `php artisan test`, `pint --test`: passed. Laravel server returned HTTP 200 for `/api/v1/health`. `/api/v1/ready` returned HTTP 503 with database true and Redis false.
- Python 3.12.10 installed via winget; virtual environment and `pip install -e '.[dev]'` succeeded. Pytest 1 passed; Ruff lint and formatting passed. Diagnostic found valid config, writable storage, Laravel connected, Redis unavailable. Celery diagnostic function returned `pong` in a local test; actual worker delivery was not tested.
- Mypy 1.18.2 passed on 27 source files using a pure Python build. Windows application control blocked the newer native build.
- Git initialized; `.env`, virtualenv, local test database, and generated artifacts are ignored.

## Limitations, blockers and acceptance

Redis is absent, so Laravel readiness and Python/Celery broker integration remain unverified. No production 9Router service or source configuration was attempted. MySQL verification used an isolated MariaDB-compatible instance in Phase 02; production MySQL 8 remains untested. The PHP CLI emits a pre-existing blocked `php_mongodb.dll` startup warning from the machine's XAMPP configuration. Phase 01 status is **Partially Completed** until Redis connectivity and all mandated integrations pass. Do not start Phase 03 automatically.
