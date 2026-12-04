# Source management API

Use the authenticated admin session and CSRF protection under /api/v1/admin/sources. The source and endpoint routes use granular capabilities. Diagnostics expose only status code, MIME type, timing, redirect count and HTTPS status.

| Method | Path relative to sources | Capability |
| --- | --- | --- |
| GET | `/`, `/overview`, `/{id}` | `sources.view` |
| POST | `/` | `sources.create` |
| PUT | `/{id}` | `sources.update` |
| POST | `/{id}/duplicate` | `sources.view`, `sources.create`, and `sources.configure` when cloning configuration |
| POST | `/validate`, `/{id}/validate`, `/{id}/validate-draft` | `sources.validate` |
| POST | `/{id}/test-connectivity` | `sources.test` and current diagnostic approval |
| POST | `/{id}/activate`, `/{id}/pause`, `/{id}/disable` | Corresponding action capability |
| GET | `/{id}/endpoints` | `sources.view` |
| POST or PUT | `/{id}/endpoints`, `/{id}/endpoints/{endpointId}` | `sources.configure` |
| GET or POST | `/{id}/permissions`, `/{id}/permission-review` | `sources.review-permissions` |
| GET | `/{id}/revisions` | `sources.view-history` |
| POST | `/{id}/restore-revision` | `sources.restore-config` |
| GET | `/{id}/crawl-history`, `/{id}/errors`, `/{id}/statistics` | `sources.view` |

The adapter contract is at `GET /api/v1/admin/source-adapters`. Configuration edits invalidate the previous review and leave the source disabled. Activation rejects planned adapters.


Listings use `q`, `source_type`, `organization_id`, `language`, `permission_status`, `configuration_status`, `operational_status`, `adapter`, and `is_enabled`. Sort by `name`, `updated_at`, or `priority`. Pagination uses the same `data` and `meta` envelope as the Phase 05 directories.

A review submits the displayed `config_version`. If the configuration changes before submission, the API returns 422 and the reviewer must reload. Approval requires ownership evidence, robots and terms review, a minimum interval and a next review date. Revisions never carry forward prior permission grants.
