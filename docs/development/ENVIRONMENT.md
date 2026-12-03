# Environment variables

Copy each `.env.example` to a local ignored `.env`. Never commit secrets.

## Frontend

| Variable | Purpose |
|---|---|
| `NEXT_PUBLIC_APP_NAME` | Display name |
| `NEXT_PUBLIC_APP_URL` | Public frontend origin |
| `NEXT_PUBLIC_API_URL` | Laravel API v1 base URL; public URL only |

## Backend

| Variable | Purpose |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | Laravel identity, environment, generated encryption key, debug mode and origin |
| `APP_TIMEZONE`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `DISPLAY_TIMEZONE` | UTC storage, localization, Asia/Kolkata display |
| `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` | Logging destinations and level |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection; proposed local database `jobsmitra` |
| `DB_CHARSET`, `DB_COLLATION` | utf8mb4 Unicode storage |
| `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`, `REDIS_DB`, `REDIS_CACHE_DB`, `REDIS_PREFIX` | Laravel Redis client, connection, database numbers and isolated key prefix |
| `CACHE_STORE`, `CACHE_PREFIX` | Redis cache and key namespace |
| `CACHE_LIMITER_STORE` | Rate limit storage. Defaults to file so readiness can report a Redis outage. |
| `QUEUE_CONNECTION`, `REDIS_QUEUE` | Laravel queue backend and namespace |
| `SESSION_DRIVER`, `SESSION_LIFETIME` | Session storage and lifetime |
| `CORS_ALLOWED_ORIGINS` | Comma-separated browser origin allowlist |
| `INTERNAL_API_KEY` | Reserved for later authenticated crawler ingestion; do not set in frontend |
| `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Logged development mail and sender |

## Crawler

| Variable | Purpose |
|---|---|
| `APP_NAME`, `APP_ENV`, `LOG_LEVEL` | Service identity, environment and log level |
| `LARAVEL_API_URL`, `LARAVEL_INTERNAL_API_KEY` | Laravel API base and reserved future internal credential |
| `REDIS_URL`, `CELERY_BROKER_URL`, `CELERY_RESULT_BACKEND` | Diagnostics, broker and result Redis connections; separate numbered databases |
| `AI_BASE_URL`, `AI_API_KEY`, `AI_MODEL` | 9Router only; API key and Combo alias |
| `AI_TIMEOUT`, `AI_MAX_RETRIES`, `AI_ENABLED` | Gateway timeout, retry bound, disabled default |
| `CRAWLER_ENABLED`, `CRAWLER_CONCURRENCY`, `CRAWLER_REQUEST_TIMEOUT`, `CRAWLER_MAX_RETRIES`, `CRAWLER_USER_AGENT` | Disabled crawler, safe concurrency and HTTP defaults |

No source is enabled for real crawling in either phase. Production must replace all local URLs and configure credentials through protected environment files.
