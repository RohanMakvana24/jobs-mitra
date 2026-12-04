# Phase 07 · Recruitment lifecycle

Status is partially implemented. This increment uses the existing recruitment schema and Phase 05 admin workspace.

- The admin API can create, list and edit drafts, add posts and date-only records, and submit, verify, approve, publish, unpublish and archive a recruitment.
- Scoped advertisement identity checks return create, skip or review-required decisions. Public IDs stay immutable. Authorized slug changes preserve direct redirects by recruitment ID.
- Published and verified records are publicly readable by canonical slug, including after archival. Draft and unpublished records stay private.
- Updates attach to the same recruitment. Publishing an update requires explicit verify and publish capabilities and an HTTPS evidence URL. The transaction records the timeline event, audit and outbox entry.
- The public page is a simple canonical view for the current phase. Worker execution remains disabled.

## Outstanding scope

The eight-step wizard, full date revision UI and status calculation, full edit screens, bulk archive, structured eligibility, fee management, document versioning, field-level provenance, manual conflict case persistence, detailed exam-stage editing and the crawler ingestion contract remain open. Equivalent submissions are detected by scoped business identity. General request-key idempotency and concurrent mutation stress testing remain open.

## Routes

- Admin UI at `/admin/recruitments/all`, `latest`, `upcoming`, `updates`, `dates` and `archive`.
- Admin API under `/api/v1/admin/recruitments`. See the [admin API guide](../api/ADMIN_RECRUITMENT_API.md).
- Published reads under `/api/v1/recruitments` and canonical pages under `/jobs`.

## Verification

The combined Laravel suite passed 60 tests and 256 assertions on isolated MySQL and in-memory SQLite fixtures. Pint passed. The lifecycle feature test exercised draft visibility, scoped retry, stable identity, date revision history, published update visibility, archival, slug redirects and the outbox.

Next.js production build, TypeScript and ESLint passed. The HTTP test on isolated MySQL verified that the canonical page displays a published fictional update and that unpublishing hides the recruitment. Chromium verified sign-in, draft creation and post creation, with no horizontal document overflow at a 390-pixel viewport. Desktop and mobile captures are under `.local/phase07/`.
