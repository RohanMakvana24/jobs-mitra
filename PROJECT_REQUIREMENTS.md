# JobsMitra project requirements

Source: owner Phase 01 brief. Future requirements below are documented, not implemented.

## 10. Complete Future Business Requirements

Document all the following requirements in `PROJECT_REQUIREMENTS.md`.

Do not implement them during Phase 01.

### Dynamic Recruitment Lifecycle

- Every recruitment has one permanent canonical page.
- New recruitment creates a new record.
- Existing recruitment updates the existing record.
- Duplicate information is skipped.
- Advertisement numbers and official references are used for identity matching.
- All important changes preserve revision history.
- Recruitment stages must be dynamic.
- Recruitment status changes automatically based on verified information.
- Expired recruitments must remain accessible.
- Never delete historical recruitment information automatically.

### Recruitment Information

- Recruitment title
- Advertisement number
- Department
- Organization
- Recruitment year
- Post names
- Vacancy details
- Category-wise vacancies
- Educational qualifications
- Age limits
- Age relaxation
- Experience requirements
- Salary
- Application fees
- Application process
- Selection process
- Important dates
- Official notification
- Official application link
- Official website
- Recruitment timeline
- Latest updates
- Related documents
- Source references
- Revision history

### Recruitment Statuses

- Upcoming
- Applications Open
- Closing Soon
- Applications Closed
- Exam Scheduled
- Call Letter Released
- Examination Completed
- Answer Key Released
- Result Declared
- Merit List Published
- Completed
- Cancelled
- Postponed

Only show upcoming recruitments when supported by an official announcement or calendar.

### Historical Archive

- Year-wise recruitment archive
- Department-wise archive
- Qualification-wise archive
- Category-wise archive
- Historical notifications
- Historical examination schedules
- Previous question papers
- Historical results
- Merit lists
- Cut-off marks
- Historical recruitment revisions

Support all available years dynamically. Do not hardcode a fixed year range.

### Automated Source Discovery

Support official and permitted unofficial sources.

Proposed official sources:

- OJAS Gujarat
- GPSC
- GSSSB
- GPSSB
- Gujarat Police
- Gujarat High Court
- State Examination Board
- Government departments
- Government universities
- Municipal corporations

Proposed unofficial sources:

- Maru Gujarat
- FreeJobAlert
- Gujarat government recruitment portals
- Examination update portals
- Educational news websites

Source permissions, terms, robots directives, technical feasibility, and rate limits must be verified before enabling crawling.

Unofficial sources are discovery sources, not automatically authoritative sources.

Official documents take precedence over unofficial information.

Do not copy third-party articles or copyrighted descriptions verbatim.

Never bypass CAPTCHA, authentication, paywalls, or access restrictions.

### Automatic Publishing

Future processing pipeline:

1. Discover source content.
2. Detect new or changed information.
3. Extract HTML or PDF content.
4. Calculate content fingerprints.
5. Skip unchanged content.
6. Process approved public notice evidence with OpenRouter free models when necessary.
7. Validate structured JSON.
8. Identify recruitment and document types.
9. Verify official references.
10. Match existing recruitment identity.
11. Create, update, or skip.
12. Preserve revision history.
13. Update recruitment timeline.
14. Refresh public website data.
15. Trigger relevant notifications.

Conflicting, incomplete, or uncertain information must enter an admin review queue instead of being automatically published as verified information.

### Public Website Modules

- Latest Jobs
- Trending Jobs
- Upcoming Jobs
- Closing Soon
- Latest Updates
- Government Jobs
- Exam Calendar
- Call Letters
- Results
- Answer Keys
- Previous Papers
- Syllabus
- Merit Lists
- Cut-off Marks
- Year-wise Archive
- Department Pages
- Qualification Pages
- Blogs
- Advanced Search
- Advanced Filters

All recruitment-related listings and updates must link to the same permanent recruitment page, optionally using section anchors.

Do not create duplicate recruitment detail pages for every update.

### Trending Engine

Trending rankings will be calculated using configurable factors such as:

- Unique views
- Watchlist count
- Recent verified updates
- Official application link clicks
- Recruitment freshness
- Time decay

Implement bot filtering and event deduplication in future phases.

AI must not be required for trending calculations.

### Student Features

- Registration and login
- Educational profile
- Qualification history
- Age and category information
- District preferences
- Job preferences
- Eligibility matching
- Personalized job recommendations
- Saved jobs
- Recruitment watchlist
- Application tracker
- Upcoming examinations
- Notification center
- Email notifications
- Deadline reminders
- Notification preferences

Eligibility matching should use deterministic rules wherever possible.

Incomplete eligibility information must be clearly identified rather than producing a false eligibility guarantee.

### Watchlist and Alerts

Users can follow individual recruitments.

Notify relevant users when:

- New matching recruitment is published.
- Application deadline changes.
- Exam date is announced.
- Call letter becomes available.
- Syllabus changes.
- Answer key is published.
- Result is declared.
- Merit list is published.
- Recruitment is postponed or cancelled.

Support notification deduplication, delivery tracking, retry handling, and configurable reminder schedules.

### Blogs and CMS

- Dynamic blog pages
- Categories
- Tags
- Rich text content
- Drafts
- Scheduled publishing
- SEO metadata
- Related articles
- Revision history

General editorial blogs will be manually managed or scheduled by administrators.

### SEO Requirements

- Dynamic SEO-friendly URLs
- Server-rendered public content
- Canonical URLs
- Dynamic sitemap
- Accurate last-modified dates
- Robots configuration
- Open Graph metadata
- Breadcrumbs
- Structured data
- Appropriate JobPosting schema for eligible active recruitments
- Removal of expired JobPosting markup
- Historical pages remain accessible
- No duplicate content generation


