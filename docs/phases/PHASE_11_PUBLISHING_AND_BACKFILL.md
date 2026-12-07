# Phase 11 · Verified publishing and historical backfill

Laravel publishes an approved, verified recruitment with recorded evidence. A linked verified notice can publish as an update once its parent recruitment is published and verified. The publisher preserves its public ID, slug, and original publication date. Publishing an update records its timeline entry and outbox event in the same database transaction. Manual and scheduled update publishing share the same code.

## Local operation

Set `VERIFIED_PUBLISHING_ENABLED=true` in the backend environment and run `php artisan schedule:work` locally for a one-minute schedule. Production can use the Laravel scheduler. For a bounded run, use `php artisan jobsmitra:publish-verified --limit=50`. These commands use existing review and approval state.

To backfill stored Phase 10 notices for a source and recruitment-year range, run:

```sh
php artisan jobsmitra:backfill-verified maru-gujarat 2025 2026 --limit=50
```

Repeat the same command to resume from the checkpoint until it reports completion. Each checkpoint commits with its batch. This backfill uses notices already reviewed and linked to a published recruitment. Remote archive discovery and re-extraction remain outside this implementation.

## Verification

The isolated feature test covers an approved recruitment, a repeated official notice, checkpoint resume, outbox and timeline deduplication, and continued access to an archived canonical page. The local MySQL command was smoke-tested against an empty recruitment table. Continuous production scheduling and a populated MySQL backfill remain unverified.

## GPSC official automatic intake

Set `GPSC_AUTO_PUBLISH_ENABLED=true` in both Laravel and the crawler, alongside the existing crawler and verified publishing gates. Celery Beat polls the GPSC open-recruitment table hourly through the crawler's guarded transport. A row must include a unique advertisement reference, positive vacancy total, open deadline, official detail URL and GPSC–OJAS application URL. The Laravel worker API applies its own validation and saves the recruitment as verified and approved. The existing Laravel scheduler publishes it. The importer preserves existing identities and skips records that already exist. It stores structured recruitment fields, official URLs and an audit entry, with no retained copy of the listing HTML. This connector processes GPSC open recruitment rows. It does not process document-verification lists, results, amendments or unofficial source proposals.

### Automatic linking from discovery sources

With `AUTO_MATCH_OFFICIAL_RECRUITMENTS=true`, Laravel checks recent recruitment proposals from Maru Gujarat and FreeJobAlert every two minutes. It links a proposal only when the organization, advertisement reference and title identify one verified record imported from GPSC's open listings and any extracted vacancies, deadline and application link agree with that record. Update notices, stale proposals and proposals with existing review decisions are skipped. The official record continues through the existing publisher and the discovery link creates no extra job page. Unmatched boards require an official connector before their proposals can be matched automatically.

### Surat Municipal Corporation intake

Set `SMC_AUTO_PUBLISH_ENABLED=true` in Laravel and the crawler to add SMC's official current advertisements to the hourly worker schedule. The connector requires a unique advertisement reference, a currently open application window, an explicit vacancy total and official notice and application links. One advertisement is stored as one permanent recruitment, including advertisements that cover multiple posts. The same automatic discovery matching supports SMC proposals where the official record and proposal agree.
