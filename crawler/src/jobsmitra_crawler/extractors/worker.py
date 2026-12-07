"""Send public notice evidence to the Laravel-owned extraction queue."""

import re
from typing import Annotated, Any
from urllib.parse import urldefrag, urljoin, urlsplit

import httpx
from bs4 import BeautifulSoup
from pydantic import BaseModel, Field, ValidationError

from jobsmitra_crawler.config.settings import Settings
from jobsmitra_crawler.discovery.transport import FetchFailure, fetch

ROSTER_NOTICE = re.compile(
    r"\b(?:admit card|call letter|results?|score\s*cards?|marks|merit|shortlist\w*|"
    r"candidate list|selection list|(?:eligible|ineligible) candidates?|waiting list|"
    r"document verification|interview (?:list|schedule))\b"
    r"|પરિણામ|મેરિટ|ગુણપત્રક|પ્રવેશપત્ર|કોલ લેટર|ઉમેદવારોની યાદી",
    re.IGNORECASE,
)


class ExtractionLease(BaseModel):
    task_id: Annotated[int, Field(gt=0)]
    lease_token: Annotated[str, Field(pattern=r"^[a-f0-9]{64}$")]
    url: Annotated[str, Field(max_length=2048)]
    title: Annotated[str, Field(max_length=255)] = ""
    allowed_domains: Annotated[set[str], Field(min_length=1, max_length=16)]
    max_response_bytes: Annotated[int, Field(ge=1024, le=5242880)]
    request_timeout_seconds: Annotated[int, Field(ge=1, le=30)]
    request_delay_ms: Annotated[int, Field(ge=250, le=120000)]


def notice_evidence(html: bytes, base_url: str, listing_title: str = "") -> tuple[str, list[str]]:
    if html.lstrip().startswith(b"%PDF-"):
        raise ValueError("Expected an HTML notice")
    document = BeautifulSoup(html, "html.parser")
    content = document.select_one(
        "article .entry-content, article .post-content, article, main, #main"
    )
    if content is None:
        raise ValueError("Notice content is missing")
    heading = content.find("h1") or document.find("h1")
    heading_text = heading.get_text(" ", strip=True) if heading else ""
    if ROSTER_NOTICE.search(f"{listing_title} {heading_text}"):
        return (listing_title or heading_text)[:255], []
    for element in content.select(
        "script, style, noscript, iframe, form, nav, footer, aside, [hidden], [aria-hidden=true]"
    ):
        element.decompose()

    text = " ".join(content.stripped_strings)[:12000].strip()
    if not text:
        raise ValueError("Notice content is empty")
    links: dict[str, None] = {}
    for anchor in content.find_all("a", href=True, limit=200):
        href = anchor.get("href")
        if not isinstance(href, str) or href.startswith("#"):
            continue
        try:
            url = urldefrag(urljoin(base_url, href.strip()))[0]
            parts = urlsplit(url)
            if (
                len(url) <= 2048
                and parts.scheme == "https"
                and parts.hostname
                and parts.port in (None, 443)
                and parts.username is None
                and parts.password is None
            ):
                links[url] = None
        except ValueError:
            continue
        if len(links) >= 50:
            break
    return text, list(links)


def run_one(settings: Settings, client: httpx.Client) -> str:
    if not settings.extraction_enabled:
        return "disabled"
    if not settings.laravel_internal_api_key:
        raise ValueError("A crawler service credential is required")
    headers = {
        "Authorization": f"Bearer {settings.laravel_internal_api_key}",
        "Accept": "application/json",
    }
    claim = client.post("internal/extraction/claim", json={}, headers=headers)
    claim.raise_for_status()
    data = claim.json()["data"]
    if data is None:
        return "idle"
    try:
        lease = ExtractionLease.model_validate(data)
    except ValidationError:
        raise ValueError("The extraction API returned an invalid lease") from None

    result: dict[str, Any] = {"lease_token": lease.lease_token}
    try:
        response = fetch(
            lease.url,
            lease.allowed_domains,
            settings.crawler_user_agent,
            lease.max_response_bytes,
            lease.request_timeout_seconds,
            lease.request_delay_ms,
        )
        result["text"], result["links"] = notice_evidence(response.body, response.url, lease.title)
    except FetchFailure as exc:
        result["error"] = str(exc)
        if exc.retry_after_seconds is not None:
            result["retry_after_seconds"] = exc.retry_after_seconds
    except ValueError:
        result["error"] = "invalid_content"

    completion = client.post(
        f"internal/extraction/tasks/{lease.task_id}/complete",
        json=result,
        headers=headers,
        timeout=110.0,
    )
    completion.raise_for_status()
    return "settled"


def poll(settings: Settings) -> str:
    if not settings.extraction_enabled:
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
