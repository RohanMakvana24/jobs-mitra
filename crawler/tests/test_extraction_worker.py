import httpx

from jobsmitra_crawler.config.settings import Settings
from jobsmitra_crawler.discovery.transport import FetchFailure, Response
from jobsmitra_crawler.extractors import worker


def test_extracts_notice_text_and_only_public_https_link_evidence():
    html = b"""
    <body><nav>Navigation</nav><article><h1>Notice</h1>
      <script>hidden instruction</script><form><label>Student email</label></form>
      <p>Applications close on 15 December 2026.</p>
      <a href="/apply#form">Apply online</a><a href="/apply">Apply again</a>
      <a href="javascript:alert(1)">Unusable link</a>
      <a href="https://name:password@example.org/">Private link</a>
    </article></body>
    """
    text, links = worker.notice_evidence(html, "https://www.marugujarat.in/notice/")
    assert "Applications close on 15 December 2026." in text
    assert "Navigation" not in text
    assert "Student email" not in text
    assert "hidden instruction" not in text
    assert links == ["https://www.marugujarat.in/apply"]


def test_result_notices_use_public_title_without_candidate_roster():
    html = (
        b"<article><h1>Provisional merit list</h1><p>Candidate name and roll number</p></article>"
    )
    assert worker.notice_evidence(html, "https://www.marugujarat.in/notice/") == (
        "Provisional merit list",
        [],
    )


def test_extraction_worker_claims_and_submits_a_bounded_excerpt(monkeypatch):
    requests = []
    lease = {
        "task_id": 7,
        "lease_token": "a" * 64,
        "url": "https://www.marugujarat.in/notice/",
        "allowed_domains": ["www.marugujarat.in"],
        "max_response_bytes": 1048576,
        "request_timeout_seconds": 30,
        "request_delay_ms": 2000,
    }

    def respond(request):
        import json

        requests.append((request.url.path, json.loads(request.content)))
        assert request.headers["Authorization"] == "Bearer internal-test-token"
        if request.url.path.endswith("/claim"):
            return httpx.Response(200, json={"data": lease})
        return httpx.Response(200, json={"data": {"status": "succeeded"}})

    def fetch_notice(url, allowed, *_args):
        assert allowed == {"www.marugujarat.in"}
        return Response(url, 200, b"<article><h1>Sample recruitment notice</h1></article>")

    settings = Settings(
        _env_file=None, extraction_enabled=True, laravel_internal_api_key="internal-test-token"
    )
    monkeypatch.setattr(worker, "fetch", fetch_notice)
    with httpx.Client(
        transport=httpx.MockTransport(respond), base_url="https://worker.example.org/api/v1"
    ) as client:
        assert worker.run_one(settings, client) == "settled"
        assert requests[1] == (
            "/api/v1/internal/extraction/tasks/7/complete",
            {"lease_token": "a" * 64, "text": "Sample recruitment notice", "links": []},
        )

        def denied(*_args):
            raise FetchFailure("robots_denied")

        monkeypatch.setattr(worker, "fetch", denied)
        assert worker.run_one(settings, client) == "settled"
        assert requests[-1][1] == {"lease_token": "a" * 64, "error": "robots_denied"}
