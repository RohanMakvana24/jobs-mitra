"""Claim and settle one Laravel-owned crawl lease."""

from dataclasses import asdict
from typing import Annotated, Any, Literal

import httpx
from defusedxml.common import DefusedXmlException
from pydantic import BaseModel, Field, ValidationError
from soupsieve import SelectorSyntaxError

from jobsmitra_crawler.config.settings import Settings
from jobsmitra_crawler.discovery.parser import discover
from jobsmitra_crawler.discovery.transport import FetchFailure, fetch


class Lease(BaseModel):
    task_id: Annotated[int, Field(gt=0)]
    lease_token: Annotated[str, Field(min_length=20, max_length=255)]
    url: Annotated[str, Field(max_length=2048)]
    allowed_domains: Annotated[set[str], Field(min_length=1, max_length=16)]
    adapter: Literal["html_listing", "html_table", "css_selector", "rss", "xml_sitemap", "json_api"]
    parser: dict[str, Any] | None = None
    max_response_bytes: Annotated[int, Field(ge=1024, le=5242880)]
    request_timeout_seconds: Annotated[int, Field(ge=1, le=30)]
    request_delay_ms: Annotated[int, Field(ge=250, le=120000)] = 1000


def run_one(settings: Settings, client: httpx.Client) -> str:
    if not settings.crawler_enabled:
        return "disabled"
    if not settings.laravel_internal_api_key:
        raise ValueError("A crawler service credential is required")
    headers = {
        "Authorization": f"Bearer {settings.laravel_internal_api_key}",
        "Accept": "application/json",
    }
    claim = client.post("internal/crawler/claim", json={}, headers=headers)
    claim.raise_for_status()
    data = claim.json()["data"]
    if data is None:
        return "idle"
    try:
        lease = Lease.model_validate(data)
    except ValidationError:
        raise ValueError("The worker API returned an invalid lease") from None
    result: dict[str, Any] = {"lease_token": lease.lease_token, "items": []}
    try:
        response = fetch(
            lease.url,
            lease.allowed_domains,
            settings.crawler_user_agent,
            lease.max_response_bytes,
            lease.request_timeout_seconds,
            lease.request_delay_ms,
        )
        items = discover(
            lease.adapter,
            response.body,
            response.url,
            lease.allowed_domains,
            lease.parser or {},
            source_url=lease.url,
        )
        result["items"] = [asdict(item) for item in items]
    except FetchFailure as exc:
        result["error"] = str(exc)
        if exc.retry_after_seconds is not None:
            result["retry_after_seconds"] = exc.retry_after_seconds
    except (ValueError, KeyError, SelectorSyntaxError, DefusedXmlException, SyntaxError):
        result["error"] = "parser"
    completed = client.post(
        f"internal/crawler/tasks/{lease.task_id}/complete", json=result, headers=headers
    )
    completed.raise_for_status()
    return "settled"


def poll(settings: Settings) -> str:
    if not settings.crawler_enabled:
        return "disabled"
    origin = httpx.URL(settings.laravel_api_url)
    if origin.scheme != "https" and not (
        settings.app_env in {"local", "testing"}
        and origin.host in {"localhost", "127.0.0.1", "::1"}
    ):
        raise ValueError("The worker API requires HTTPS outside local testing")
    with httpx.Client(
        base_url=origin, timeout=5.0, trust_env=False, follow_redirects=False
    ) as client:
        return run_one(settings, client)
