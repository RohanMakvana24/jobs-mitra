# Health API

`GET /api/v1/health` returns a safe static liveness response. `GET /api/v1/ready` checks database and Redis, returns 200 only when both connect, and returns 503 otherwise. Responses expose boolean checks only and no credentials or host details. Other v1 endpoints belong to later phases.
