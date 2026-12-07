# Phase 14 · Trending jobs and live updates

The public **Job activity** page has Trending Jobs, Upcoming Jobs and Live Updates. Live Updates refreshes the first page each minute and shows published, verified notices on published, verified recruitments, including archived recruitments with notices. Each item links to the original recruitment URL. Upcoming jobs require a future application date in India time and recorded HTTPS notice evidence. Cancelled, postponed, completed and archived recruitments stay out of Upcoming.

Trending ranks published, verified and non-archived recruitments without AI. The scoring weights cover views, official application clicks, watchlist additions, verified updates and publication freshness. **Admin → Analytics → Trending Analytics** shows current rankings, and administrators with platform settings permission can edit weights and the 1–30 day window. Signals in the most recent half of the window receive full weight. Signals in the older half receive half weight.

Browser events use a keyed daily digest of IP and user agent. The digest changes at midnight in India. A unique constraint deduplicates type and recruitment combinations even when requests overlap. The database does not store the raw IP or user agent for these events. Obvious crawler and preview user agents are ignored. This heuristic is neither an identity measure nor full bot detection. Watchlist scores use existing rows, when available.

Local MySQL migration and empty API responses, isolated scoring and visibility tests, and the production frontend build were checked. Production traffic and populated MySQL ranking performance remain unverified.
