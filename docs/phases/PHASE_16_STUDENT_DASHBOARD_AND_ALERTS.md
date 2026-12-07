# Phase 16 · Student dashboard and alerts

The student dashboard groups deadlines, published upcoming exams, saved recruitments, the watchlist, profile matches, private application tracking, and notifications. Students can save, follow and track a recruitment from its public page. Saved and followed records are independent. A followed recruitment can be muted. In-app and email preferences are separate for followed updates, deadlines and new preference matches.

The Laravel scheduler runs `jobsmitra:student-alerts` every five minutes. It collects published verified notices from the seven-day window after the student followed the recruitment, reminds followers when a deadline is today or tomorrow in Asia/Kolkata, and alerts on recently published jobs matching saved preferences. Preference matches are informational. The collector deduplicates by student and event, and creates email deliveries in the same transaction as notifications.

Email is opt-in. Delivery checks the student's current email and follow preferences, increments its attempt count under lock and retries a mail transport failure after bounded delays. A reservation with an unknown outcome expires to a failed state for review. Local mail uses the existing array transport, so the local smoke check does not send external mail.

Isolated checks exercise duplicate alert suppression, email-only visibility, a retry after a simulated transport failure, preference matching, saved and followed jobs, application tracking, and cross-account isolation. Individual deadline changes generate an update alert when represented by a verified published notice. Production SMTP delivery and sustained scheduling are unverified.
