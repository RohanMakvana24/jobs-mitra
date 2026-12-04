# Security standards

No hardcoded secrets; use ignored local `.env` files. Validate requests and source data, use parameterized Eloquent queries, CORS allowlists, CSRF protection where applicable, rate limits, and future role-based authorization. Internal ingestion APIs will require service authentication and must never be public. Treat HTML, PDFs, and AI output as untrusted. Future crawling needs SSRF protection, access permission review, resource limits, prompt injection defenses, and no CAPTCHA or paywall bypass. Validate uploads, redact sensitive logs and audit records, back up MySQL, rotate secrets, review dependencies, and define retention policies before production. These future controls are documented, not claimed as implemented.

Phase 06 source diagnostics require current explicit approval and an exact domain allowlist. Each hop validates all resolved addresses and pins the connection to a validated public IP. See [network security](docs/crawler/NETWORK_SECURITY.md).

Phase 07 public reads select published, verified recruitment records. Admin writes require existing session and capability checks. Verification URLs are evidence references and do not cause server-side downloads.

The Phase 08 worker fetches only approved public destinations, validates all DNS answers, pins sockets and checks robots policy before fetching listings. Control the internal worker API with a dedicated rotatable credential and restricted network access.
