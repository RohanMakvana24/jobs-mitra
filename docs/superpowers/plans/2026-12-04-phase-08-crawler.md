# Phase 08 implementation plan

1. Create a Laravel-managed task lease and approval-gated internal worker API.
2. Build a bounded crawler transport and fixture-tested content adapters.
3. Connect Celery polling to the worker contract and store discoveries without mutating recruitments.
4. Expose real operational records in the current admin workspace and verify the local integration.
