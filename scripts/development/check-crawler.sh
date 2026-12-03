#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../../crawler"
.venv/bin/jobsmitra-diagnose
