# Project status

- Phase 01: Partially completed. Frontend, Laravel, Python 3.12 and local API connectivity work; Redis connectivity and full worker delivery remain blocked.
- Phase 02: Partially completed. 114 tables and 97 model classes exist; isolated MariaDB migrations, seeders, tests and rollback pass. MySQL 8 verification, comprehensive model metadata and broader fixtures/tests remain.
- Phase 03: Partially implemented. Student and admin session authentication, recovery endpoints, session controls, interactive admin bootstrap and starter Next.js screens exist. Full integration verification remains open.
- Phase 04: Partially implemented. Shared foundations, auth styling, starter components and the development showcase are available.
- Phase 05: Implemented locally, with verification and outstanding acceptance checks tracked in the [admin phase report](docs/phases/PHASE_05_ADMIN_PANEL.md).
- Phase 06: Implemented locally. See the [verification report](docs/phases/PHASE_06_MASTER_DATA_SOURCE_MANAGEMENT.md) for acceptance evidence and remaining work.
- Phase 07: Partially implemented. See the [recruitment report](docs/phases/PHASE_07_RECRUITMENT_LIFECYCLE.md).
- Phase 08: Partially implemented. The worker filters FreeJobAlert for recognized Gujarat recruiters. The optional Maru Gujarat source adds ten category feeds with shared discovery records. See the [crawler discovery report](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md).
- Phase 09: OpenRouter key administration and public HTML extraction proposals are implemented locally. Gateway verification uses mocks. See the [Phase 09 report](docs/phases/PHASE_09_OPENROUTER_EXTRACTION.md).
- Phase 10: Manual proposal verification, scoped identity matching and draft update linking are implemented. See the [Phase 10 report](docs/phases/PHASE_10_VERIFICATION_AND_DEDUPLICATION.md).
- Phase 11: Verified publishing and checkpointed backfill of stored notices are implemented. Remote archive ingestion and production scheduling remain open. See the [Phase 11 report](docs/phases/PHASE_11_PUBLISHING_AND_BACKFILL.md).
- Phase 12: Examination stages, versioned resources and public archive are implemented locally. See the [Phase 12 report](docs/phases/PHASE_12_EXAM_RESOURCES.md).
- Phase 13: Blog drafts, revisions, taxonomy, SEO and scheduled publication are implemented locally. See the [Phase 13 report](docs/phases/PHASE_13_BLOGS_AND_CMS.md).
- Phase 14: Trending scores, upcoming jobs and verified live updates are implemented locally. See the [Phase 14 report](docs/phases/PHASE_14_TRENDING_AND_LIVE_UPDATES.md).
- Phase 15: Student profiles, preference matching and conservative post eligibility checks are implemented locally. See the [Phase 15 report](docs/phases/PHASE_15_STUDENT_PROFILE_AND_ELIGIBILITY.md).
- Phase 16: Student dashboard, application tracker and preference-based alerts implemented locally. See the [Phase 16 report](docs/phases/PHASE_16_STUDENT_DASHBOARD_AND_ALERTS.md).
- Phase 17: Public recruitment search, historical archive, canonical metadata and sitemaps are implemented locally. See the [Phase 17 report](docs/phases/PHASE_17_PUBLIC_WEBSITE_AND_SEO.md).
- Phase 18: Local release tooling and acceptance checks are in place. Live VPS deployment and verification are pending. See the [Phase 18 report](docs/phases/PHASE_18_TESTING_AND_PRODUCTION_DEPLOYMENT.md).

Status reflects verified work only. See phase reports for exact results.

## Remaining work by phase

| Phase | What works today | What is still open |
| --- | --- | --- |
| [01 · Foundation](docs/phases/PHASE_01_FOUNDATION.md) | Local frontend, backend, crawler runtime, and API connectivity. | Verify broker connectivity and end-to-end worker delivery and recovery. |
| [02 · Database](docs/phases/PHASE_02_DATABASE_ARCHITECTURE.md) | Schema and models are in place; migrations and rollback were checked on isolated MariaDB. | Verify on MySQL 8, complete model relationships and casts, and expand fixtures and integrity tests. |
| [03 · Authentication](docs/phases/PHASE_03_AUTHENTICATION.md) | Student and admin sign-in, recovery endpoints, and session controls exist. Admin sign-in was checked locally in a browser. | Complete browser and service integration checks, real email delivery verification, session management UI, and full role mapping. |
| [04 · Design system](docs/phases/PHASE_04_GLOBAL_DESIGN_SYSTEM.md) | Shared tokens, authentication screens, and starter components are available. | Expand forms, navigation, overlays, and tables; bundle a Gujarati font and check accessibility, zoom, and browser coverage. |
| [05 · Admin panel](docs/phases/PHASE_05_ADMIN_PANEL.md) | The admin workspace and reporting dashboard are implemented locally. | Verify real invitation email delivery and privileged MFA; measure dashboard performance under concurrent load. |
| [06 · Master data and sources](docs/phases/PHASE_06_MASTER_DATA_SOURCE_MANAGEMENT.md) | Admins can manage master data, source configuration, reviews, and revision history. | Complete the Gujarat district roster and record permission reviews for any source endpoints that require them. |
| [07 · Recruitment lifecycle](docs/phases/PHASE_07_RECRUITMENT_LIFECYCLE.md) | Basic recruitment drafts, publication controls, and canonical public pages exist. | Complete the admin wizard and editing screens, date and status revisions, structured eligibility and fees, document versioning, field-level provenance, and detailed exam-stage editing. |
| [08 · Crawler discovery](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md) | A live FreeJobAlert fetch returned 5 Gujarat candidates from 100 entries. An isolated MySQL and Redis run verified Celery Beat delivery, repeat-run deduplication, and worker restart recovery after lease expiry. | Continuous production scheduling, PDF extraction, content change detection, and deeper source health reporting remain open. |

## Gujarat launch gaps

- **Gujarat intake coverage:** Monitor for Gujarat recruiters missing from FreeJobAlert's All India feed or excluded by the current issuer filter.
- **Verified public jobs:** Extract and verify recruitment details such as deadlines and official apply links, then publish them to the public job list. Discovery records do not publish jobs today.
- **Exam updates on the same job page:** Link timetables, syllabus, call letters, answer keys, and results to the original recruitment when those updates are available. The automated workflow is not implemented yet.
