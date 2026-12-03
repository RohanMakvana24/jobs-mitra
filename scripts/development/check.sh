#!/usr/bin/env bash
set -euo pipefail
for command in php composer node corepack python3; do
  if ! command -v "$command" >/dev/null 2>&1; then echo "Missing prerequisite: $command" >&2; exit 1; fi
done
echo "Prerequisites found. Configure backend/.env, frontend/.env and crawler/.env from examples."
php --version | head -n 1
node --version
python3 --version
