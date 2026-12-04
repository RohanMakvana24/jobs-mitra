# Admin navigation

The protected workspace starts at `/admin`. Workspace, Recruitment, Examination, Automation, Master Data, User Management, Content, Notifications, Analytics and System organize administrative pages. Navigation and command results respect account permissions.

Functional routes cover overview, activity, users, roles, permissions, audit logs, health, account, security and platform settings. Future recruitment, examination, automation, CMS and notification destinations identify their planned phase. Future destination shells carry no live operation controls.

| Administrative function | Page |
| --- | --- |
| Overview and Activity Center | `/admin`, `/admin/activity` |
| Automation and sources preview | `/admin/automation` |
| Student records | `/admin/users/students`, `/admin/users/students/[id]` |
| Administrator records | `/admin/users/administrators`, `/admin/users/administrators/[id]` |
| Roles and permissions | `/admin/users/roles`, `/admin/users/roles/[id]`, `/admin/users/permissions` |
| Health and audit | `/admin/system/health`, `/admin/system/audit-logs` |
| My account and active sessions | `/admin/account`, `/admin/security` |
| Platform defaults | `/admin/settings/general`, `/admin/settings/seo`, `/admin/settings/features` |

The header bell opens recorded administrative activity. The administrative notification inbox and delivery system are scheduled for a future phase.

Phase 06 adds the Master Data overview at `/admin/master-data`, catalog list/create/detail/edit routes beneath it, and the source registry at `/admin/automation/sources`. Official and unofficial lists, the wizard, and source detail tabs are children of the registry. The old source and master-data shell URLs redirect to their functional destinations where applicable.
