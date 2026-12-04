# Administrative API

Requests use the existing JobsMitra session and CSRF workflow. Call `GET /sanctum/csrf-cookie` before sign-in or on expiry. Send JSON and the standard `X-XSRF-TOKEN` header on mutations. Administrative data is private and uncached. Validation errors use HTTP 422. Requests without authentication receive 401 and unauthorized accounts receive 403.

All paths below are relative to `/api/v1/admin`.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/dashboard` | Overview metrics, analytics, pipeline, sources and activity |
| GET | `/dashboard/metrics` | Current and comparison metrics |
| GET | `/dashboard/activity` | Recent audit-safe activity |
| GET | `/dashboard/recruitment-analytics` | Monthly, departmental, status, year and vacancy aggregates |
| GET | `/system/health` | Service health probes |

Overview, metrics and recruitment analytics accept optional `from` and `to` dates in `YYYY-MM-DD` format. The largest supported interval is 366 inclusive calendar days.

| Method | Path | Capability |
| --- | --- | --- |
| GET | `/students`, `/students/{id}` | `admin.students` |
| PATCH | `/students/{id}/status` | `admin.students` |
| GET | `/administrators`, `/administrators/{id}`, `/administrators/assignable-roles` | `admin.administrators` |
| POST | `/administrators`, `/administrators/{id}/invitation` | `admin.administrators` |
| PATCH | `/administrators/{id}/status` | `admin.administrators` |
| PUT | `/administrators/{id}/roles` | `admin.administrators` |
| GET | `/roles`, `/roles/{id}`, `/permissions` | `admin.roles` |
| POST | `/roles` | `admin.roles` |
| PUT | `/roles/{id}`, `/roles/{id}/permissions` | `admin.roles` |
| GET | `/audit-logs`, `/audit-logs/{id}` | `admin.audit` |
| GET, PATCH | `/settings` | `admin.settings` |
| GET | `/search?q=…` | Results limited by account-directory permissions |

Dashboard presets use `range=today|last-7-days|last-30-days|this-month|last-month|this-year`.

For personal security activity, call `/dashboard/activity?scope=account`. This limits output to the signed-in account's authentication events even for audit administrators.

Invitation and resend responses include separate status fields for password setup and email verification. Resend is restricted to active, unverified administrators within the caller’s role-management authority.
