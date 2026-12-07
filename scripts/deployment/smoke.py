#!/usr/bin/env python3
"""Check an operator-supplied JobsMitra origin using read-only requests."""

import argparse
import concurrent.futures
import json
import statistics
import time
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET

SITEMAP_NS = "{http://www.sitemaps.org/schemas/sitemap/0.9}"
LOAD_PATHS = ("/jobs", "/api/v1/recruitments", "/api/v1/job-activity/trending")


def request(origin, path):
    started = time.monotonic()
    target = urllib.request.Request(
        origin + path, headers={"Accept": "application/json" if path.startswith("/api/") else "*/*"}
    )
    try:
        with urllib.request.urlopen(target, timeout=15) as response:
            return response.status, response.read(), (time.monotonic() - started) * 1000
    except urllib.error.HTTPError as response:
        return response.code, response.read(), (time.monotonic() - started) * 1000


def check(origin, path, expected):
    code, body, _ = request(origin, path)
    if code not in expected:
        raise SystemExit(f"{path} returned HTTP {code}, expected {expected}")
    return body


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("origin", help="JobsMitra origin you operate")
    parser.add_argument("--requests", type=int, default=0, help="Additional read requests, 0–100")
    parser.add_argument("--concurrency", type=int, default=3, help="Concurrent read requests, 1–8")
    parser.add_argument("--internal-denied", action="store_true", help="Confirm the public worker API returns 403")
    args = parser.parse_args()
    origin = args.origin.rstrip("/")
    parts = urllib.parse.urlsplit(origin)
    if (
        parts.scheme not in ("http", "https") or not parts.hostname or parts.username or parts.password
        or parts.path or parts.query or parts.fragment
        or not 0 <= args.requests <= 100 or not 1 <= args.concurrency <= 8
    ):
        parser.error("Supply a valid origin and bounded load options")

    health = json.loads(check(origin, "/api/v1/health", (200,)))
    if not health.get("success"):
        raise SystemExit("Laravel health did not report success")
    for path in ("/", "/jobs", "/jobs/archive", "/blogs", "/exam-resources", "/job-activity", "/robots.txt"):
        check(origin, path, (200,))
    check(origin, "/api/v1/admin/dashboard", (401, 403))
    check(origin, "/api/v1/student/profile", (401, 403))
    check(origin, "/jobs/deployment-smoke-nonexistent-2cd24f", (404,))
    if args.internal_denied:
        check(origin, "/api/v1/internal/crawler/config", (403,))

    index = ET.fromstring(check(origin, "/sitemap.xml", (200,)))
    if index.tag != SITEMAP_NS + "sitemapindex":
        raise SystemExit("Expected a sitemap index")
    pages = ET.fromstring(check(origin, "/sitemaps/pages.xml", (200,)))
    if pages.tag != SITEMAP_NS + "urlset":
        raise SystemExit("Expected a static sitemap URL set")
    print("Public pages, access control, HTTP 404 and sitemap smoke checks passed.")

    if args.requests:
        with concurrent.futures.ThreadPoolExecutor(max_workers=args.concurrency) as pool:
            paths = [LOAD_PATHS[index % len(LOAD_PATHS)] for index in range(args.requests)]
            results = list(pool.map(lambda path: request(origin, path), paths))
        if any(code != 200 for code, _, _ in results):
            raise SystemExit("The bounded load check returned a non-200 response")
        durations = sorted(result[2] for result in results)
        p95 = durations[(95 * len(durations) + 99) // 100 - 1]
        print(f"{len(results)} reads, concurrency {args.concurrency}, median {statistics.median(durations):.0f} ms, p95 {p95:.0f} ms.")


if __name__ == "__main__":
    main()
