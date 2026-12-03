# Proposed VPS deployment

Ubuntu 24.04, Nginx with Let's Encrypt TLS, PHP-FPM for Laravel, MySQL, Redis, PM2 for Next.js and externally configured 9Router, and systemd for one low-concurrency Celery worker plus Beat. Use bounded task queues, one heavy PDF/OCR task, per-service Redis namespaces, log rotation, disk and memory monitoring, and database backups. The 4 GB / 2 vCPU host is a starting constraint, not a load-test claim. No production deployment occurred in Phases 01–02.
