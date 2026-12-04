# Admin recruitment API

All routes below are under /api/v1/admin/recruitments and use the existing admin session and CSRF flow. The recruitment view permission is required. Writes also require the corresponding recruitment capability.

- GET or POST / lists records or creates a draft. GET accepts q, year, view and page.
- GET or PATCH /{id} reads or edits a draft. The identifier can be the internal ID or immutable public ID.
- POST /{id}/{action} supports submit-review, verify, approve, publish, unpublish, archive and change-slug. Verification requires evidence_url and a slug change requires slug.
- GET /{id}/{section} lists posts, dates, updates, timeline or revisions. POST adds a record to posts, dates or updates.
- PATCH /{id}/dates/{dateId} revises an unverified date-only record and records its previous values and reason.
- POST /{id}/updates/{updateId}/publish requires evidence_url and both verification and publication capabilities.

The recruitment permission seeder grants these capabilities to Super Admin. Use it after updating an existing seeded database.
