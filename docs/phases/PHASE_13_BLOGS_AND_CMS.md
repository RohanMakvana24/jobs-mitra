# Phase 13 · Blogs and CMS

Manage blogs, categories and tags under **Admin → Content Management**. Editors can save Markdown drafts and view revision history. Administrators with `content.publish` can publish immediately, schedule the selected revision in India time, cancel a schedule, or archive an article.

Editing appends a revision. A scheduled revision remains pinned if an editor subsequently changes the draft. Laravel publishes due revisions under a row lock, updating article content, categories, tags and related recruitment links in the same transaction. Run `php artisan schedule:work` for the local scheduler or `php artisan jobsmitra:publish-blogs` to process due entries once.

The public routes are `/blogs` and `/blogs/{slug}`. Articles support category and tag browsing, related posts and public recruitment links. Raw HTML and unsafe Markdown links are blocked by the renderer. SEO title, description, canonical and Open Graph metadata use published content. Configure `NEXT_PUBLIC_SITE_URL` for the deployed canonical origin.

The isolated test verifies publisher permissions, draft visibility, pinning and idempotency of scheduled revisions, Markdown sanitization, taxonomy filtering, revision history and archival. The local MySQL migration and editorial permission seeder were applied. Media uploads and production scheduler verification remain open.
