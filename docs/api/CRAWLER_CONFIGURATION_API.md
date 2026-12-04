# Crawler configuration API contract

Phase 06 prepared strict versioned models. Phase 08 uses a lease protocol that delivers one eligible endpoint to the worker without exporting the full source registry.

## Phase 08 worker transport

The worker endpoints are under `/api/v1/internal/crawler`. They require a dedicated bearer secret of at least 32 characters. Set the same secret as `CRAWLER_WORKER_TOKEN` in Laravel and `LARAVEL_INTERNAL_API_KEY` in the worker. Rotate both values together to revoke an old credential. Keep the API on a restricted network and use HTTPS beyond local development.

- `GET /config` describes the protocol version, execution gate and supported adapters.
- `POST /claim` schedules and leases one due approved endpoint or returns null.
- `POST /tasks/{id}/complete` accepts the lease token and bounded raw link metadata, or a safe error classification. Completion revalidates the source and configuration revision.

The Laravel and Python execution defaults are both disabled. This protocol handles discovery metadata. It does not ingest authoritative recruitment updates.
