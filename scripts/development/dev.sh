#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
test -f backend/.env || { echo 'Create backend/.env from backend/.env.example' >&2; exit 1; }
test -d backend/vendor || { echo 'Run scripts/development/install.sh' >&2; exit 1; }
test -d frontend/node_modules || { echo 'Run scripts/development/install.sh' >&2; exit 1; }
(cd backend && exec php artisan serve --host=127.0.0.1 --port=8000) & backend_pid=$!
corepack pnpm --dir frontend dev & frontend_pid=$!
pids=("$backend_pid" "$frontend_pid")
if [[ ${JOBSMITRA_DEV_AUTOMATION:-false} == true ]]; then
  if [[ ! -x crawler/.venv/bin/celery || ! -f crawler/.env ]]; then
    echo 'Automation needs crawler/.venv and crawler/.env.' >&2
  else
    mkdir -p .local
    (cd backend && exec php artisan schedule:work) & pids+=("$!")
    (cd crawler && exec .venv/bin/celery -A jobsmitra_crawler.tasks.celery_app:app worker --concurrency=1) & pids+=("$!")
    (cd crawler && exec .venv/bin/celery -A jobsmitra_crawler.tasks.celery_app:app beat --schedule=../.local/dev-celery-beat) & pids+=("$!")
  fi
fi
cleanup() { kill "${pids[@]}" 2>/dev/null || true; wait "${pids[@]}" 2>/dev/null || true; }
trap cleanup EXIT INT TERM
echo "JobsMitra started: frontend http://localhost:3000, API http://127.0.0.1:8000/api/v1/health"
wait -n "${pids[@]}"
