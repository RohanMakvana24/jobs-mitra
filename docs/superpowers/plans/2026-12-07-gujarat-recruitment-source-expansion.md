# Gujarat Recruitment Source Expansion Implementation Plan

> Execute the approved phase task by task with the `superpowers:executing-plans` skill. Check off a step after its acceptance check passes.

**Goal** — Reliably discover more Gujarat government recruitment notices and connect verified vacancies and updates to one permanent page per recruitment.

**Architecture** — Python and Celery fetch approved public evidence through the existing guarded transport. Laravel owns source permissions, durable leases, recruitment identity, review and publishing. Next.js continues to serve the existing canonical pages and admin workflows.

**Scope** — Start with Phase 08 discovery for OJAS, AMC and Arogya Sathi, in that order. Later rollout sections map to existing phases and require the owner's separate scope approval before implementation. The [source inventory](../../crawler/GUJARAT_RECRUITMENT_PLATFORMS.md) records candidate portals. Earlier read-only checks reached 24 source pages, including sites with archives, metadata or empty listings.

## Global constraints

- Use Next.js, Laravel, MySQL, Redis and Python/Celery. Use isolated MySQL and Redis test targets and preserve existing data.
- Record exact hosts and paths, terms, robots rules, request limits and permission review for each enabled source. Reuse the [network controls](../../crawler/NETWORK_SECURITY.md) and [permission policy](../../crawler/SOURCE_PERMISSION_POLICY.md). Pause a source on access denial and use an independently approved official alternative when available.
- Treat fetched content as untrusted evidence. Preserve issuer, original links, timestamps and revisions. Store timestamps in UTC and display Asia/Kolkata time.
- Use deterministic HTML parsing first. Any AI extraction goes through free OpenRouter models using approved public evidence. Exclude student data and candidate rosters.
- Match on official issuer and scoped advertisement reference. Preserve public IDs, slugs and history. Send ambiguous matches, missing facts and contradictory notices to admin review.

## Task 1 — Establish the Phase 08 baseline

- [ ] Inspect worker, Beat, Laravel scheduler, source flags and permission reviews. Record counts and failure reasons for pending and failed extraction jobs. Verify whether the processes and flags belong to the intended environment.
- [ ] Confirm Python lease claim and completion against the isolated Laravel API. Reuse `crawler/src/jobsmitra_crawler/discovery/worker.py`, `backend/app/Support/Crawler/WorkerQueue.php` and the existing admin Crawl Runs and Discovered Items views.
- [ ] Run the existing discovery and queue checks. Record the baseline separately from pilot results so an idle poll, an empty listing and a rejected fetch can be distinguished.

## Task 2 — OJAS discovery pilot

- [ ] Capture small synthetic or sanitized fixtures for OJAS current advertisement links, a department table, an empty department and repeated notices. Start with the approved public homepage and the [linked advertisement list](https://ojas.gujarat.gov.in/AdvtList.aspx?type=lCxUjNjnTp8=).
- [ ] Extend `crawler/src/jobsmitra_crawler/discovery/ojas.py` and `crawler/tests/test_ojas.py`. Keep the existing operator-assisted reader working. Use permitted static HTML for scheduled discovery and bind each record to its actual issuing department, including GSSSB or GPRB. Keep a title-only listing as discovery when it lacks a reliable advertisement reference.
- [ ] Route candidates through the existing leased worker and discovery persistence. Test shared listing URLs, multiple boards with the same reference, Gujarati deadlines and notices that are updates. A repeat poll must preserve the same discovery and an amended deadline must create a revision.
- [ ] Run two bounded polls in the isolated environment after source review. Compare the discovered titles, issuer and deadlines against the official page and verify the admin displays the source links.

## Task 3 — AMC and Arogya Sathi discovery pilots

- [ ] Add focused parsers in `crawler/src/jobsmitra_crawler/discovery/` with fixtures and tests under `crawler/tests/`. Register endpoints through the existing source configuration and use the same lease and persistence path as OJAS.
- [ ] For [AMC](https://amcmodules.ahmedabadcity.gov.in/AMCWEBREC/HRMS/FRMVACANCYDETAIL.ASPX), parse advertisement and notification tables separately. Preserve post titles and application or interview windows. Where vacancy count is listed as zero or notice download requires a postback, keep the record for review until official details are verified.
- [ ] For [Arogya Sathi](https://arogyasathi.gujarat.gov.in/CurrentOpenings.aspx), parse public openings and advertisement references. Preserve the actual health authority and district where displayed. Cover empty tables, intermittent timeouts and changed rows.
- [ ] Replay each source twice, with one modified fixture on a third pass. Confirm an unchanged notice makes no duplicate, a changed notice retains its history, and an access failure is recorded without turning existing jobs into closed vacancies.

## Task 4 — Verified publication after Phase 08 acceptance

- [ ] For approved Phase 09 work, route eligible public evidence through the existing extraction queue. Add bounded official PDF text extraction when authorized, retaining document provenance and sending scanned or unparseable notices to review.
- [ ] For approved Phase 10 work, reuse the verification workflow and `backend/app/Support/Verification/OfficialRecruitmentMatching.php`. Test one advertisement arriving through OJAS and Maru Gujarat, the same number used by two issuers, and a corrected deadline linked to the original advertisement.
- [ ] For approved Phase 11 work, reuse `backend/app/Support/Publishing/VerifiedPublishing.php`. Extend `backend/tests/Feature/ReleasePipelineTest.php` to show one verified recruitment creates one public page, a later verified exam notice updates it, and replay creates no extra page or follower notification.
- [ ] Keep the pilot sources in review-backed publishing until each source consistently supplies a verifiable issuer, advertisement reference, dates and official application details. Enable any unattended publication per source through the existing approval process.

## Task 5 — Roll out and measure coverage

- [ ] After the first three sources pass, assess [Junagadh](https://jumc.gujarat.gov.in/recruitment) and [GMRC](https://careers.gujaratmetrorail.com/) as the next adapters. Assess Gyan Sahayak, SEB, HC–OJAS, GSRTC and MGVCL for distinct notice types. Treat source availability and notice completeness as separate checks.
- [ ] Track remaining coverage by issuer and district. Keep AMC-specific and other permitted RSS feeds as discovery inputs. Record gaps for Anganwadi and district notices when official evidence is unavailable or access remains restricted.
- [ ] Before an approved deployment, verify Celery worker and Beat health, Laravel schedule execution, recent successful runs, queue age, and retry recovery. Pause individual endpoints through the source registry if a listing changes shape or repeatedly fails. Keep discoveries and published history available for review.
- [ ] Record the source URL, sample notice reference, observed run time, extraction outcome, verification outcome and canonical URL for each accepted pilot. Update the relevant phase report with actual results.

## Verification commands

Run in the configured test environments. Inspect the named database and Redis targets first.

```sh
# crawler/
.venv/bin/python -m pytest -q
.venv/bin/ruff check .
.venv/bin/mypy src

# backend/
php artisan test --filter='CrawlerWorkerTest|SourceDiscoveryTest|ProposalVerificationTest|ReleasePipelineTest'
vendor/bin/pint --test
```

If public or admin UI changes are needed within an approved phase, run `pnpm lint`, `pnpm typecheck` and `pnpm build` in `frontend/`, then check the canonical recruitment page and admin review flow in a browser.
