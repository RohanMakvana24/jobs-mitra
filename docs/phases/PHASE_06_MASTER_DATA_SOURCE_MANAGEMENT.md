# Phase 06 · Master Data and Source Management

## Implementation

The Phase 05 workspace now has master-data and source administration. The reference catalog reuses the 11 existing master registries. It supports search, filters, create and edit, archive/reactivate, dependency inspection, and CSV preview, confirmation and export. Alias normalization preserves English and Gujarati letters and marks, and normalized conflicts require review.

Source administration manages official and unofficial records, endpoints, adapter-specific parser settings, interval and manual schedules, permissions and revision history. Connectivity is a permission-gated, bounded HEAD request with validated and pinned destinations. The proposed registry contains seven official and two unofficial entries, all disabled. The acceptance seeder has one department, 15 Gujarat districts, 13 qualifications three normalized aliases and one inactive proposed specialization. GPSC and Gujarat Police remain unverified placeholders.

## Schema and security

The December 4 migrations numbered 000003 and 000004 extend existing metadata and add source permission reviews and configuration revisions. The same Laravel session, Sanctum authentication, CSRF and RBAC remain authoritative. The Super Admin receives management capabilities and Admin receives registry view access. Sensitive changes are audited. All adapter entries are planned and execution stays disabled.

A Python configuration reader protocol and strict versioned models are available. Internal HTTP routes await scoped, revocable service authentication. No crawler, parser or scheduler execution was started.

## Verification

- Incremental migrations ran on the existing isolated MySQL 8 acceptance and test schemas.
- The Laravel suite passed 59 tests and 221 assertions. Includes master-data, source, diagnostic approval, DNS pinning and redirect tests.
- Local HTTP acceptance verified authorized sign-in, student denial, department create/archive, draft source creation, denied unapproved diagnostic, denied activation, revision access and sign-out.
- Python locked-environment tests passed 6 tests. Ruff lint and formatting passed, and mypy checked 28 source files.
- Next.js production build, ESLint, TypeScript and changed-scope Prettier passed.
- The production preview passed browser checks on eight Phase 06 views at 320, 390 and 1440 pixels. The six-step source wizard saved a draft and displayed its endpoint. Detail links for review, revision history and schedule were checked. Screenshots are in `.local/phase06/screenshots/`.
- External network requests were not used for connectivity tests. Production egress and third-party permission policy remain deployment requirements.

## Documentation

- [Master data](../master-data/MASTER_DATA_ARCHITECTURE.md)
- [Master data API](../api/MASTER_DATA_API.md)
- [Source management](../crawler/SOURCE_MANAGEMENT.md)
- [Network security](../crawler/NETWORK_SECURITY.md)
- [Source management API](../api/SOURCE_MANAGEMENT_API.md)
- [Python and future internal configuration API](../api/CRAWLER_CONFIGURATION_API.md)

## Remaining acceptance work

The Gujarat district seed is a verified subset, and external source permission reviews still require an authorized reviewer. No live connectivity has been approved or exercised. The workspace command palette lists the administrative destinations. Searching individual source and master records is available through their registries. Confirm the full district roster and real source permissions before production adoption.

Phase 07 is a separate implementation scope.
