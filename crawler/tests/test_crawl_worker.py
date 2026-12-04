import json

import httpx

from jobsmitra_crawler.config.settings import Settings
from jobsmitra_crawler.discovery.transport import Response
from jobsmitra_crawler.discovery.worker import run_one


def test_worker_posts_only_raw_candidates(monkeypatch):
    body = b'<article><a href="/notice.pdf">New notice</a></article>'
    monkeypatch.setattr(
        "jobsmitra_crawler.discovery.worker.fetch",
        lambda url, *args: Response(url, 200, body),
    )
    settings = Settings(
        _env_file=None, crawler_enabled=True, laravel_internal_api_key="fixture-token"
    )
    calls = []

    def handle(request):
        calls.append(request.url.path)
        assert request.headers["Authorization"] == "Bearer fixture-token"
        if request.url.path.endswith("/claim"):
            return httpx.Response(
                200,
                json={
                    "data": {
                        "task_id": 1,
                        "lease_token": "a" * 40,
                        "url": "https://example.org/jobs",
                        "allowed_domains": ["example.org"],
                        "adapter": "html_listing",
                        "parser": {"listing": {"item_selector": "article"}},
                        "max_response_bytes": 10000,
                        "request_timeout_seconds": 5,
                    }
                },
            )
        assert json.loads(request.content) == {
            "lease_token": "a" * 40,
            "items": [
                {"url": "https://example.org/notice.pdf", "title": "New notice", "kind": "document"}
            ],
        }
        return httpx.Response(200, json={"data": {"status": "completed"}})

    with httpx.Client(
        base_url="https://api.example.org/api/v1/", transport=httpx.MockTransport(handle)
    ) as client:
        assert run_one(settings, client) == "settled"
    assert calls == ["/api/v1/internal/crawler/claim", "/api/v1/internal/crawler/tasks/1/complete"]


def test_disabled_worker_does_not_contact_api():
    with httpx.Client() as client:
        assert run_one(Settings(_env_file=None), client) == "disabled"
