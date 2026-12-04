# Roadmap

Exactly 18 owner-approved phases. Statuses describe actual implementation.

## Phase 01: Complete Project Foundation

- Objective: Establish monorepo and runtime foundations.
- Scope: Establish monorepo and runtime foundations; implement only in this phase.
- Dependencies: None.
- Expected deliverables: Three services, environment examples, CI and scripts.
- Testing requirements: Lint, build, health, integration.
- Acceptance criteria: All foundations and connectivity verified.
- Implementation status: Partially completed.

## Phase 02: Advanced Database Architecture

- Objective: Model normalized business data.
- Scope: Model normalized business data; implement only in this phase.
- Dependencies: 01.
- Expected deliverables: Migrations, models, seeders, schema docs.
- Testing requirements: MySQL migration, integrity, relationship tests.
- Acceptance criteria: All domains and MySQL verification pass.
- Implementation status: Partially completed.

## Phase 03: Authentication & Security

- Objective: Secure accounts and roles.
- Scope: Secure accounts and roles; implement only in this phase.
- Dependencies: 02.
- Expected deliverables: Sanctum flows, policies, audit controls.
- Testing requirements: Auth and authorization tests.
- Acceptance criteria: Access control verified.
- Implementation status: Partially completed.

## Phase 04: Premium Global Design System

- Objective: Create shared design language.
- Scope: Create shared design language; implement only in this phase.
- Dependencies: 01.
- Expected deliverables: Tokens, components, guidelines.
- Testing requirements: Accessibility and visual checks.
- Acceptance criteria: Shared system approved.
- Implementation status: Partially completed.

## Phase 05: High-Level Premium Admin Panel

- Objective: Build admin interface from owner prompt.
- Scope: Build admin interface from owner prompt; implement only in this phase.
- Dependencies: 03,04.
- Expected deliverables: Admin layouts and workflows.
- Testing requirements: UI and access tests.
- Acceptance criteria: Owner design prompt implemented.
- Implementation status: Not started.

[Phase 05 implementation and verification](docs/phases/PHASE_05_ADMIN_PANEL.md)

## Phase 06: Master Data & Source Management

- Objective: Manage normalized reference data.
- Scope: Manage normalized reference data; implement only in this phase.
- Dependencies: 02,05.
- Expected deliverables: Master data and source APIs.
- Testing requirements: CRUD, validation, permission tests.
- Acceptance criteria: Reviewable source management.
- Implementation status: Not started.

[Phase 06 implementation and verification](docs/phases/PHASE_06_MASTER_DATA_SOURCE_MANAGEMENT.md)

## Phase 07: Dynamic Recruitment Lifecycle

- Objective: Manage permanent recruitment records.
- Scope: Manage permanent recruitment records; implement only in this phase.
- Dependencies: 02,06.
- Expected deliverables: Lifecycle, updates, revision workflows.
- Testing requirements: Identity and lifecycle tests.
- Acceptance criteria: One page per recruitment.
- Implementation status: Not started.

[Phase 07 implementation and verification](docs/phases/PHASE_07_RECRUITMENT_LIFECYCLE.md)

## Phase 08: Advanced Python Crawling Engine

- Objective: Discover permitted source changes.
- Scope: Discover permitted source changes; implement only in this phase.
- Dependencies: 01,06.
- Expected deliverables: Adapters, rate limits, monitoring.
- Testing requirements: Fixture and permission tests.
- Acceptance criteria: No unauthorized crawling.
- Implementation status: Not started.

[Phase 08 implementation and verification](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md)

## Phase 09: 9Router AI Extraction Engine

- Objective: Extract structured proposals via gateway.
- Scope: Extract structured proposals via gateway; implement only in this phase.
- Dependencies: 08.
- Expected deliverables: Gateway client and schemas.
- Testing requirements: Mock gateway and validation tests.
- Acceptance criteria: No direct provider integration.
- Implementation status: Not started.

## Phase 10: Data Verification & Deduplication

- Objective: Resolve provenance and identity.
- Scope: Resolve provenance and identity; implement only in this phase.
- Dependencies: 07,09.
- Expected deliverables: Review and deduplication workflows.
- Testing requirements: Conflict and identity tests.
- Acceptance criteria: Official evidence controls decisions.
- Implementation status: Not started.

## Phase 11: Automatic Publishing & Historical Backfill

- Objective: Publish verified updates and archives.
- Scope: Publish verified updates and archives; implement only in this phase.
- Dependencies: 10.
- Expected deliverables: Transactional ingestion and backfill.
- Testing requirements: Idempotency and outbox tests.
- Acceptance criteria: History preserved.
- Implementation status: Not started.

## Phase 12: Examination & Resource Management

- Objective: Manage examination records.
- Scope: Manage examination records; implement only in this phase.
- Dependencies: 07,11.
- Expected deliverables: Resource and exam workflows.
- Testing requirements: Revision and attachment tests.
- Acceptance criteria: Independent historical resources supported.
- Implementation status: Not started.

## Phase 13: Blogs & Advanced CMS

- Objective: Manage editorial content.
- Scope: Manage editorial content; implement only in this phase.
- Dependencies: 03,04.
- Expected deliverables: CMS and scheduling.
- Testing requirements: Publishing and SEO tests.
- Acceptance criteria: Editorial workflow verified.
- Implementation status: Not started.

## Phase 14: Trending Jobs & Live Updates Engine

- Objective: Rank activity without AI.
- Scope: Rank activity without AI; implement only in this phase.
- Dependencies: 07,11.
- Expected deliverables: Metrics and scoring.
- Testing requirements: Deduplication and ranking tests.
- Acceptance criteria: Configurable scores verified.
- Implementation status: Not started.

## Phase 15: Student Profile & Eligibility Engine

- Objective: Match students deterministically.
- Scope: Match students deterministically; implement only in this phase.
- Dependencies: 03,07.
- Expected deliverables: Profiles and rule engine.
- Testing requirements: Eligibility and uncertainty tests.
- Acceptance criteria: No false eligibility guarantees.
- Implementation status: Not started.

## Phase 16: Premium Student Dashboard & Smart Alerts

- Objective: Deliver personalized experience.
- Scope: Deliver personalized experience; implement only in this phase.
- Dependencies: 04,15.
- Expected deliverables: Dashboard and alert flows.
- Testing requirements: Notification retry and UI tests.
- Acceptance criteria: Preferences and dedupe work.
- Implementation status: Not started.

## Phase 17: Premium Public Website & Advanced SEO

- Objective: Publish public discovery experience.
- Scope: Publish public discovery experience; implement only in this phase.
- Dependencies: 04,07,12,13,14.
- Expected deliverables: Public pages and SEO.
- Testing requirements: Accessibility, canonical and schema tests.
- Acceptance criteria: Permanent pages and valid SEO.
- Implementation status: Not started.

## Phase 18: Testing & Production Deployment

- Objective: Harden and deploy on VPS.
- Scope: Harden and deploy on VPS; implement only in this phase.
- Dependencies: 01-17.
- Expected deliverables: Security, load tests and deployment.
- Testing requirements: End-to-end and operational tests.
- Acceptance criteria: Production gates met.
- Implementation status: Not started.

