# Admin dashboard

Report dates represent inclusive Asia/Kolkata days. Laravel converts the boundaries to a half-open UTC interval. The default interval is the last 30 calendar days. The previous period uses the same number of calendar days.

| Measure | Source | Scope |
| --- | --- | --- |
| Recruitment records | `recruitments.created_at` | Selected period |
| Active applications | Recruitment lifecycle `applications_open` | Current |
| Upcoming recruitments | Recruitment lifecycle `upcoming` | Current |
| Student registrations | Student-role users and `users.created_at` | Selected period |
| Pending verification | Unverified extracted records | Current |
| Active sources | Enabled source records | Current |
| Successful crawl runs | Completed successful crawl records | Selected period |
| Failed processing tasks | Failed crawl tasks with a completion timestamp | Selected period |

Recruitment charts group period records by month of entry, lifecycle status, recruitment year and department. Vacancy totals sum recruitment-level advertised values, and missing values are counted separately. An entirely unknown total is null.

Source health uses actual synchronization evidence when available. The pipeline reports stored counts where the schema supports them and identifies automation as scheduled for a future phase. The dashboard does not initiate crawler, extraction or delivery work.
