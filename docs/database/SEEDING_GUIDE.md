# Seeding

Run `php artisan db:seed --class=MasterDataSeeder` after migrations. This is idempotent and creates no account. Proposed sources remain disabled and use `.invalid` placeholder URLs pending official permission and URL review. Run `php artisan db:seed --class=DemoDataSeeder` only in an isolated development database. It refuses production and adds four explicitly fictional draft recruitments plus a fictional historical paper. Demo data is not a claim about actual vacancies.
