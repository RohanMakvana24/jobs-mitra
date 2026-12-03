# Phase 02: Database architecture

## Objective and implementation

Build normalized business data structures while preserving the Phase 01 architecture. Five new Laravel migrations cover 16 business domains. Actual isolated database: **114 tables**, **941 columns**, **169 foreign keys**, and **97 model classes**. These counts include Laravel framework tables/models where applicable. The schema supports permanent recruitment identity, posts, official and unofficial provenance, dates and revisions, flexible exam stages, documents, historical papers, crawler and AI audit records, verification evidence, outbox, student engagement, analytics, CMS, SEO, and audit. No business automation or UI was implemented.

## Migrations and decisions

`2026_12_03_000001` core master/student/source/recruitment; `000002` documents, eligibility and lifecycle; `000003` resources and pipeline; `000004` engagement, analytics, CMS and platform; `000005` extraction provenance. Public IDs are ULIDs and canonical slugs cannot change through the Recruitment model. Scoped identifiers permit legitimate advertisement-number reuse. Null vacancy and date fields preserve unknown values. Date-only data remains `date`; no fake midnight timestamps. Recruitment year remains independent of latest update year. Source records are disabled by default. InnoDB, utf8mb4, UTC storage, and safe foreign key restrictions are intended.

## Seeders and fixtures

`MasterDataSeeder` is idempotent and creates roles, permissions, Gujarat and five sample districts, qualification names and aliases, categories, examination types, six organizations, and six disabled source placeholders. It creates no account. `DemoDataSeeder` refuses production and created four clearly fictional draft recruitments (2024–2027), three posts under the 2026 record, a fictional deadline update, and an independent historical paper. It does not yet cover every proposed conflict, student, notification, and examination fixture scenario.

## Commands and actual results

- Inspected existing XAMPP data directories without changing them. Initialized an isolated MariaDB 10.4.32 instance under ignored `.local/mysql` on port 33306 and created only `jobsmitra_phase02_test`.
- First MySQL-compatible migration exposed overlong constraint names; fixed names and reran `migrate:fresh` **only on the isolated disposable test database**. All migrations then passed. Migration `000005` applied incrementally. Engagement migration rollback and reapply passed on the same isolated test database.
- Master and demo seeders passed. Counts: 4 recruitments, 3 posts, 13 qualifications, 1 independent historical paper.
- `php artisan test`: 11 passed, 24 assertions on the isolated MySQL-compatible connection. Tests cover stable identity, Gujarati text, multi-post, unknown vacancies, year-preserving update, scoped identifier reuse, outbox idempotency, watchlist versus save, historical paper, date revision precision, source URL uniqueness, and blog slug uniqueness. `pint --test` passed after formatting.
- EXPLAIN used indexes for published jobs, pending crawl tasks, and unread notifications on tiny fixtures. This does not demonstrate production-scale performance.
- Schema exports generated `DATA_DICTIONARY.md`, `DATABASE_SCHEMA.md`, and `INDEXING_STRATEGY.md` from the actual isolated database.

## Limitations and manual configuration

Target MySQL 8 was unavailable; MariaDB compatibility is not a substitute for final MySQL 8 verification. Real database credentials were neither invented nor committed. Redis is absent. Model shells exist for most tables, but not every model has complete casts, relationships, scopes, or factories. Several requested demo scenarios and broad integrity/performance tests remain. These gaps keep Phase 02 **Partially Completed**. Configure an isolated MySQL 8 database, run all migrations and seeders there, extend fixtures/tests and model metadata, and rerun representative EXPLAIN before marking complete. No existing user database was reset or changed.
