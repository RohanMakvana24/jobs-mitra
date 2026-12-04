# Admin permission matrix

| Permission | Seeded role | Access |
| --- | --- | --- |
| `admin.access` | Admin, Super Admin | Workspace, dashboard and personal account |
| `admin.students` | Admin, Super Admin | Student directory and account status |
| `admin.administrators` | Super Admin | Administrator directory and management |
| `admin.roles` | Super Admin | Roles and permissions |
| `admin.audit` | Super Admin | Audit directory and cross-account activity |
| `admin.settings` | Super Admin | Allowlisted platform settings |

The backend checks the active account, verified email and `admin.access` on every admin request. Capability checks also apply when a user sends a request directly. Seed an existing environment with `php artisan db:seed --class=AdminPermissionSeeder` after applying the Phase 05 migration. Use the master seeder on fresh development databases.
