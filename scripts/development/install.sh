#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
bash scripts/development/check.sh
corepack pnpm --dir frontend install --frozen-lockfile
(cd backend && composer install --no-interaction)
(cd crawler && python3 -m venv .venv && .venv/bin/python -m pip install -e '.[dev]')
echo "Dependencies installed. Configure local environment files before starting services."
