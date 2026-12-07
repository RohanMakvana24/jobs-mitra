# Phase 18 — Testing and production deployment

## Implemented

- VPS templates for Nginx and PHP-FPM, PM2, Celery worker and Beat, and the Laravel scheduler. The HTTPS template limits the internal worker routes and detailed readiness endpoint to loopback.
- A read-only Laravel release check for production settings, HTTPS, secure session cookies, MySQL 8 migrations and Redis.
- MySQL backup and isolated restore scripts. The backup refuses to overwrite an existing output. Restore rejects a populated rehearsal schema.
- A public smoke script covering main pages, guest access restrictions, sitemap XML and HTTP 404, with an optional bounded load check and public worker-route denial check.
- Recruitment pages check slug visibility before rendering. Missing and unpublished slugs return HTTP 404. Renamed slugs redirect to the canonical public path.
- A Laravel acceptance test carries a fictional notice through crawler discovery, mocked free-model extraction, human verification, publication to one permanent page and exactly one follower notification across repeated processing.

## Local evidence

- Laravel passed 87 application tests and seven database architecture tests on a fresh MySQL schema. Pint passed. The crawler passed 27 Python tests, Ruff and mypy. Frontend lint, type checking and production build passed.
- Release readiness passed against local MySQL and Redis using production-shaped environment overrides.
- Production Next.js locally passed the smoke script. The sample of 30 reads at concurrency 3 reported a 94 ms median and 195 ms p95 on the local host.
- An isolated MySQL rehearsal matched the restored fictional row. Repeat restore and backup overwrite attempts were rejected.

## VPS acceptance

Production deployment requires the target hostname, VPS access and TLS. The live Nginx, PHP-FPM, PM2 and systemd checks, external route restrictions, real SMTP delivery and the VPS capacity check remain pending. Follow the [VPS runbook](../deployment/PROPOSED_VPS.md).
