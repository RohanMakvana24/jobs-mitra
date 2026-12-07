# Architecture

The Next.js design system uses centralized CSS tokens and reusable components under `frontend/src/components`. Interactive primitives run in client components. Design specifications live under `docs/design`.

Next.js App Router renders public, student, and admin interfaces and calls Laravel REST APIs. Laravel owns MySQL business data, authorization, publishing decisions, and notification records. Python discovers source content and submits bounded public evidence to an authenticated internal Laravel API. Laravel stores extraction attempts and schema-validated review proposals. Python never writes Laravel business tables. Redis namespaces for Laravel cache/queues and Python Celery are separate. OpenRouter is the only AI gateway. Laravel owns credentials and uses free structured-output routing. Extraction is disabled by default. No containers.

Initial production target: Ubuntu 24.04, Nginx, PHP-FPM, MySQL, Redis, PM2 for Next.js, systemd for Python workers, Let's Encrypt; 4 GB RAM and 2 vCPU. Limit crawler concurrency and heavy PDF processing, bound queues, rotate logs, monitor disk and memory, and shut workers down gracefully. This is a proposed architecture, not deployed infrastructure.

All recruitment pages retain permanent public IDs and canonical slugs. MySQL stores UTC and utf8mb4; presentation uses Asia/Kolkata. Laravel migrations define the authoritative schema. Phase 02 adds business data tables; following phases implement business workflows.

Phase 05 uses a dedicated Next.js admin workspace and Laravel session-backed administrative APIs. Laravel enforces capability checks, logs sensitive changes and serves bounded report queries on the existing schema. See [admin architecture](docs/admin/ADMIN_ARCHITECTURE.md).

Phase 06 extends the existing master-data and source tables. Laravel owns source settings, permissions and revision history. Python consumes a versioned configuration contract. Source diagnostics are bounded and approval-gated.

Phase 07 uses the existing recruitment schema for draft publication, child records, permanent slugs and transactional outbox events. See [recruitment architecture](docs/recruitment/RECRUITMENT_ARCHITECTURE.md).

Phase 08 introduces a Python listing worker and Laravel-owned durable leases. The internal service API accepts raw discovery evidence only. See [Phase 08](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md).
