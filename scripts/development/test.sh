#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
(cd frontend && corepack pnpm lint && corepack pnpm typecheck && corepack pnpm build)
(cd backend && php artisan test && php vendor/bin/pint --test)
(cd crawler && .venv/bin/python -m pytest && .venv/bin/python -m ruff check . && .venv/bin/python -m mypy src)
