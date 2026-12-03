# Database architecture

Laravel migrations are authoritative. The development schema has 114 tables including framework migrations, cache and queue tables, and 97 Eloquent model classes. MySQL-compatible InnoDB and utf8mb4 were validated on isolated MariaDB 10.4; a target MySQL 8 instance still requires verification. All timestamps store UTC; Asia/Kolkata is a display setting. Date-only facts use `date` and exact times use `timestamp`, with null for unknown values.

## Domains and ownership

- Users and permissions: `users`, `roles`, `permissions`, role pivots, Sanctum token table in Phase 03.
- Student data: `student_profiles`, `student_educations`, preference pivots in Phase 15.
- Master data: `states`, `districts`, `departments`, `organizations`, categories, qualifications, aliases, reservation, employment, and examination types in Phase 06.
- Source management: `sources`, endpoints, crawl configs, sync states in Phase 06 and 08.
- Recruitment and identity: `recruitments`, identifiers, source links, slug redirects, duplicate candidates, posts, vacancies, and locations in Phase 07 and 10.
- Eligibility: rule groups and rules, post qualifications, age relaxations, experience requirements, fees in Phase 15.
- Lifecycle: important dates, date revisions, updates, timeline events, status history, revisions in Phase 07 and 11.
- Documents and examinations: document metadata, versions, associations, stages, schedules, patterns, syllabi, papers, keys, call letters, results, merit lists, cutoffs in Phase 12.
- Crawler and publishing: crawl runs and tasks, discoveries, snapshots, errors, backfill checkpoints, extraction, verification, ingestion, publishing, transactional outbox in Phases 08â€“11.
- Engagement: saved jobs, watchlists, applications, notifications, deliveries, reminders in Phases 15â€“16.
- Analytics: daily metrics, trending scores, events, configurations in Phase 14.
- CMS and platform: blogs, tags, revisions, media, SEO, redirects, settings, flags in Phases 13 and 17.
- Audit: administrative actions and audit logs in Phases 03 and 05.

Deletion uses restrict for historical recruitment and source associations, cascade for private user-owned pivots, and nullable actor FKs for audit history. No business recruitment table is soft-deleted. Historical records are archived by status and retain permanent URLs. See DATABASE_SCHEMA.md for every foreign key and DATA_DICTIONARY.md for every actual column, type, nullability, and default.

Schema deviations: `student_preferred_categories` refers to job categories. Individual notification IDs use unsigned BIGINT rather than Laravel's UUID notification default; all application notification logic must use this schema. `recruitment_source_links` has an ID for source-specific provenance. `extracted_records` serves the proposed `extraction_results` role, while `verification_conflicts` serves the proposed `data_conflicts` role. Alias normalization collapses equivalent spellings, but never asserts legal equivalence.
