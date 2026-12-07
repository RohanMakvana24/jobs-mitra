"""Declarative bounded extraction of untrusted listing links."""

import json
import re
from dataclasses import dataclass
from typing import Any
from urllib.parse import urldefrag, urljoin, urlsplit

from bs4 import BeautifulSoup
from defusedxml.ElementTree import fromstring

from jobsmitra_crawler.discovery.transport import url_scope

FREEJOBALERT_FEED = "https://www.freejobalert.com/feed"
GUJARAT_RECRUITERS = {
    "gpsc": ("gujarat public service commission",),
    "gsssb": (
        "gujarat subordinate service selection board",
        "gujarat secondary service selection board",
        "gujarat gaun seva pasandgi mandal",
    ),
    "gpssb": ("gujarat panchayat service selection board",),
    "gmrc": ("gujarat metro rail corporation",),
    "hc": ("gujarat high court", "high court of gujarat"),
    "police": ("gujarat police", "gujarat police recruitment board"),
}


@dataclass(frozen=True)
class Candidate:
    url: str
    title: str
    kind: str


def mapping_value(record: Any, path: str) -> Any:
    for segment in path.split("."):
        if not isinstance(record, dict):
            return None
        record = record.get(segment)
    return record


def gujarat_rss_entry(title: str, description: str) -> bool:
    title = " ".join(title.casefold().split())
    description = " ".join(description.casefold().split()).removeprefix("the ")
    for abbreviation, names in GUJARAT_RECRUITERS.items():
        for name in names:
            if re.match(rf"{name}\b", title):
                return True
            if re.match(rf"{abbreviation}\b", title) and re.match(rf"{name}\b", description):
                return True
    return False


def discover(
    adapter: str,
    content: bytes,
    base: str,
    allowed: set[str],
    parser: dict[str, Any],
    *,
    source_url: str | None = None,
) -> list[Candidate]:
    found: list[tuple[str, str]] = []
    if adapter in {"html_listing", "html_table", "css_selector"}:
        soup = BeautifulSoup(content, "html.parser")
        listing = parser.get("listing") or {}
        for item in soup.select(listing.get("item_selector", "body"), limit=200):
            link = item.select_one(listing.get("link_selector", "a"))
            title = (
                item.select_one(listing["title_selector"])
                if listing.get("title_selector")
                else link
            )
            value = link.get(listing.get("link_attribute", "href")) if link else None
            if isinstance(value, str):
                found.append((value, title.get_text(" ", strip=True) if title else ""))
    elif adapter in {"rss", "xml_sitemap"}:
        root = fromstring(content)
        gujarat_only = (source_url or base).rstrip("/") == FREEJOBALERT_FEED
        for element in root.iter():
            kind = element.tag.rsplit("}", 1)[-1]
            if kind == "loc" and adapter == "xml_sitemap" and element.text:
                found.append((element.text.strip(), ""))
            if kind in {"item", "entry"} and adapter == "rss":
                children = {node.tag.rsplit("}", 1)[-1]: node for node in element}
                link, title = children.get("link"), children.get("title")
                title_text = (title.text or "") if title is not None else ""
                description = children.get("description")
                description_text = (description.text or "") if description is not None else ""
                if gujarat_only and not gujarat_rss_entry(title_text, description_text):
                    continue
                if link is not None:
                    value = link.get("href") or (link.text or "").strip()
                    found.append((value, title_text))
            if len(found) >= 200:
                break
    elif adapter == "json_api":
        mapping = parser.get("mapping") or {}
        rows = mapping_value(json.loads(content), mapping["items"])
        if not isinstance(rows, list):
            raise ValueError("Configured JSON records are missing")
        for row in rows[:200]:
            url, title = mapping_value(row, mapping["url"]), mapping_value(row, mapping["title"])
            if isinstance(url, str):
                found.append((url, title if isinstance(title, str) else ""))
    else:
        raise ValueError("Unsupported adapter")

    results: dict[str, Candidate] = {}
    for raw_url, title_text in found:
        try:
            if not raw_url or raw_url.startswith("#"):
                continue
            url = urldefrag(urljoin(base, raw_url))[0]
            url_scope(url, allowed)
        except ValueError:
            continue
        kind = "document" if urlsplit(url).path.lower().endswith(".pdf") else "page"
        results.setdefault(
            url,
            Candidate(url, title_text.strip()[:255] or urlsplit(url).path[:255] or url[:255], kind),
        )
    return list(results.values())
