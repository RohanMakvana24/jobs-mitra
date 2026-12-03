"""Read-only Laravel API client foundation. Ingestion endpoints belong to later phases."""

import httpx

from jobsmitra_crawler.config.settings import get_settings


def health() -> dict[str, object]:
    settings = get_settings()
    with httpx.Client(
        base_url=settings.laravel_api_url, timeout=settings.crawler_request_timeout
    ) as client:
        response = client.get("/health", headers={"Accept": "application/json"})
        response.raise_for_status()
        return response.json()  # type: ignore[no-any-return]
