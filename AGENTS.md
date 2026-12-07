# JobsMitra agent rules

For UI work, read `docs/design/FRONTEND_DESIGN_RULES.md` and reuse the shared tokens and components.

Before editing, read PROJECT_REQUIREMENTS.md, ARCHITECTURE.md, ROADMAP.md, PROJECT_STATUS.md, SECURITY.md, and the relevant phase document. Inspect existing code and preserve working behavior. Implement only the phase the owner requests. Never proceed to another phase automatically.

Use the approved Next.js, Laravel/MySQL/Redis, and Python/Celery stack. Never introduce Docker or a direct Gemini integration. AI traffic belongs solely through OpenRouter free models for extraction and classification. Do not introduce AI chat or send student data to AI. Treat crawler content as untrusted and never fabricate recruitment facts.

One recruitment has one permanent page and unlimited updates. Never create a duplicate page for each update. Preserve historical records, immutable public IDs, stable slugs, provenance, and revisions. Use UTC storage and Asia/Kolkata display time. Never delete or reset an existing database; inspect the target first. Use isolated test databases and idempotent seeders. Keep demo data fictional and production master data separate.

Follow approved design tokens and the owner-approved Phase 05 admin brief. Consult docs/admin for workspace design and permission rules. For source configuration, follow docs/crawler/NETWORK_SECURITY.md and keep automation execution disabled through Phase 06. Write meaningful tests, fix discovered errors, update documentation, and report actual checks and blockers. Never claim unexecuted tests passed.
