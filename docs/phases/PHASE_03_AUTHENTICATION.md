# Phase 03 authentication

Status is partially implemented.

Laravel web middleware applies CSRF and session handling to the versioned authentication routes. Next.js proxies those routes and the Sanctum CSRF endpoint during local development. Laravel checks account status and resolves admin access from the existing role and permission tables. Run the master data seeder on a prepared database to grant the admin permission to the Admin and Super Admin roles.

Set FRONTEND_URL for reset email links and configure a mail transport before testing real email delivery. The environment example uses array mail. Keep credentials out of mail and request logs. Use HTTPS and SESSION_SECURE_COOKIE=true for deployment. Database sessions support listing and individual revocation. Redis sessions can use the bulk password hash invalidation behavior and still need live verification.

Implemented registration, login, admin login, email verification, password reset and change, session controls, audit entries, and basic frontend pages. After seeding roles and configuring mail, run `php artisan jobsmitra:create-admin` from an interactive terminal and verify the address before signing in. Outstanding work includes development accounts, legal pages, complete role permission mapping, session management UI, additional security controls and full browser, MySQL and Redis integration checks.
