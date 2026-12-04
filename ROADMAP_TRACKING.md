# Jobs Mitra – Development Roadmap

This tracker records the statuses supplied by the project owner. Implementation and verification details are in [Project Status](PROJECT_STATUS.md).

## Project overview

Jobs Mitra is a Gujarat recruitment platform for discovering job notices, verifying them against official sources, and giving students one permanent page per recruitment. That page is designed to keep the full history of application dates, exam notices, call letters, results, and later corrections. The project also plans an exam resource library, eligibility matching, watchlists, and alerts. [Project requirements](PROJECT_REQUIREMENTS.md)

Next.js serves the Admin, student, and public interfaces. Laravel manages permissions, MySQL records, and publishing. Python and Celery discover source updates, with Redis supporting worker queues. The planned AI extraction and classification use self-hosted 9Router. [Architecture](ARCHITECTURE.md) · [Security](SECURITY.md)

## Current position · 4 December 2026

**Phase 08 is the active development phase.** The local app has foundation services, a recruitment schema, admin login and permissions, shared UI components, a source registry, and a manual recruitment workflow. Admins can create drafts and publish verified records to a canonical public page. The `Completed*` entries below preserve the owner's tracking labels. Phase reports still list outstanding acceptance work across earlier phases. [Project status](PROJECT_STATUS.md) · [Phase 07 report](docs/phases/PHASE_07_RECRUITMENT_LIFECYCLE.md)

| Area | Current result |
| --- | --- |
| Maru Gujarat | One live RSS worker run saved 10 candidate entries, verified in Admin under Discovered Items. The pilot used a configured public feed without a manual approval record. |
| OJAS Gujarat | Department selection was verified with an offline fixture. The live listing returned a block page from the current environment, so OJAS remains disabled and no live entries were imported. Admin supports importing a selected department's saved HTML. |
| Crawler coverage | Single-page discovery and deduplication are implemented. Continuous live scheduling, recovery after worker restarts, and broader detail-page, PDF, and pagination support are still open. |
| Extraction and publishing | Admin can manually verify and publish recruitment records. Automated extraction, verification, and publication from crawler discoveries are pending. |

The immediate Phase 08 milestone is to prove scheduled discovery on the Maru Gujarat feed across repeated runs, confirm that unchanged entries are skipped, and verify recovery after a worker restart. Phase 09A through 18 remain planned. [Phase 08 report](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md)

## Phase tracker

| Phase | Module | Status |
| --- | --- | --- |
| 01 | Project Foundation | Completed\* |
| 02 | Advanced Database Architecture | Completed\* |
| 03 | Authentication, RBAC & Security | Completed\* |
| 04 | Premium Global Design System | Completed\* |
| 05 | Advanced Admin Panel | Completed\* |
| 06 | Dynamic Source Management | Completed\* |
| 07 | Recruitment Lifecycle Engine | Completed\* |
| 08 | Automated Python Web Crawler | In progress |
| 09A | Custom AI Gateway & Multi-Account Management | Pending |
| 09B | Smart Model Routing & Automatic Fallback | Pending |
| 09C | AI Recruitment Data Extraction | Pending |
| 10 | Data Verification & Duplicate Detection | Pending |
| 11 | Automatic Publishing & Historical Data | Pending |
| 12 | Exam Resources, Old Papers & Study Materials | Pending |
| 13 | Dynamic Blogs & CMS | Pending |
| 14 | Trending & Upcoming Jobs Engine | Pending |
| 15 | Personalized Job Eligibility Matching | Pending |
| 16 | Student Dashboard, Watchlist & Alerts | Pending |
| 17 | Premium Public Website & Advanced SEO | Pending |
| 18 | Final Testing, Security & VPS Deployment | Pending |

## Planned work through Phase 18

This section records the owner-requested direction for future work. Phase 08 is in progress. The exact-URL public RSS pilot has successfully imported Maru Gujarat discoveries without a manual review record. Other sources remain on the existing review workflow. See the [Phase 08 report](docs/phases/PHASE_08_CRAWLER_DISCOVERY.md).

### Phase 08 · Automated public-source discovery

- Let an admin add a public RSS/Atom feed, sitemap, HTML listing, or public API URL once. For endpoints eligible under the source's public rules, remove the dependency on a manually recorded Approved review, ownership evidence, and recurring review dates. Routine crawling should require no permission request, API key for public pages, or daily manual import.
- In Laravel, replace the mandatory manual review for eligible public endpoints with automatic checks and a recorded eligibility result. Preserve per-source pause controls, the worker execution gate, the internal service credential, and audit history. Leave unknown or blocked endpoints paused with a reason when public rules, robots directives, or access restrictions prevent the planned use.
- In Python, fetch only configured public endpoints. Respect robots directives, rate limits, `Retry-After`, and access restrictions. Validate public DNS/IP addresses and allowed hosts at every redirect, bound request sizes and retries, and skip login walls, paywalls, and CAPTCHAs. Treat source content as untrusted.
- Finish bounded pagination, linked detail-page discovery, and approved public PDF fetching and text extraction. Store discovery URLs, titles, timestamps, and fingerprints. Show new entries, skipped endpoints, and failures in Admin. Keep third-party feeds such as Maru Gujarat classified as discovery sources and use original official notices as evidence for recruitment facts.
- Acceptance: Add an eligible public RSS endpoint in Admin and verify that the scheduled worker populates **Discovered Items** without a manual review record. Re-run the same feed to verify deduplication, change one entry to verify a snapshot, and verify that blocked and private destinations produce no fetch. Verify a live source only after its public rules have been checked.

### Phase 09A · AI gateway and account configuration

- Use the existing self-hosted 9Router as the sole AI gateway. Configure service credentials and account access through the gateway, with secrets kept server-side. Verify startup and credential rotation with test credentials.

### Phase 09B · Model routing and fallback

- Route extraction or classification requests through 9Router with bounded timeouts, retries, and fallback. Verify recovery from a timeout or unavailable model without duplicate processing or direct provider calls.

### Phase 09C · Recruitment data extraction

- Turn discovered official HTML and PDF evidence into schema-validated proposals with source references. Treat extracted content as untrusted, leave missing facts unknown, and keep student data out of AI requests. Verify schema rejection, provenance, and handling of conflicting or incomplete source material.

### Phase 10 · Verification and duplicate detection

- Match records using official identifiers, recruiting organization, and source evidence. Route uncertain matches and conflicting facts to review. Verify that repeated notices attach to the same recruitment and distinct notices retain separate identities.

### Phase 11 · Publishing and historical data

- Publish verified changes to one permanent recruitment page with a stable public ID and slug. Preserve revisions and source history, and resume historical backfills from saved checkpoints. Verify that retries produce one update and that archived pages still resolve.

### Phase 12 · Exam resources

- Add exam schedules, answer keys, old papers, and study materials with provenance. Verify that resources link to the correct exam or recruitment and remain accessible in the archive.

### Phase 13 · Blogs and CMS

- Add drafts, scheduled publishing, revisions, and SEO metadata for editorial content. Verify editor permissions and scheduled publication.

### Phase 14 · Trending and upcoming jobs

- Rank jobs using deduplicated activity and verified updates. Use official announcements or calendars for upcoming jobs. Verify scoring, time decay, and exclusion of unverified entries.

### Phase 15 · Eligibility matching

- Match student profiles against verified recruitment criteria with deterministic rules. Verify boundary cases and show when the available data is insufficient to determine eligibility.

### Phase 16 · Student dashboard and alerts

- Add watchlists, profile matches, deadlines, and notification preferences. Verify access control, duplicate suppression, and delivery retries.

### Phase 17 · Public website and SEO

- Build public search, filters, archives, and permanent recruitment pages with canonical URLs, sitemaps, and appropriate structured data. Verify accessibility and removal of expired JobPosting markup while archived pages remain accessible.

### Phase 18 · End-to-end verification and VPS deployment

- Verify the full path from a scheduled public source fetch through discovery, extraction, verification, publication, and alerts. Test blocked sources, retries, worker restarts, queue recovery, backup restoration, and rollback. Deploy the approved stack to the VPS once these checks pass.
