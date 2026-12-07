import pytest

from jobsmitra_crawler.discovery.parser import discover
from jobsmitra_crawler.discovery.transport import Destination, validate_destination


@pytest.mark.parametrize(
    "url",
    [
        "http://localhost",
        "http://169.254.169.254",
        "https://other.example.org/",
        "https://user@example.org/",
        "https://example.org:444/",
        "https://example.org\\@other.org/",
    ],
)
def test_unapproved_destination_is_rejected(url):
    with pytest.raises(ValueError):
        validate_destination(url, {"example.org"}, lambda host: ["8.8.8.8"])


def test_mixed_dns_answers_are_rejected():
    with pytest.raises(ValueError):
        validate_destination(
            "https://example.org/", {"example.org"}, lambda host: ["8.8.8.8", "10.1.1.1"]
        )


def test_public_destination_is_pinned():
    assert validate_destination(
        "https://example.org/", {"example.org"}, lambda host: ["8.8.8.8"]
    ) == Destination("example.org", 443, "8.8.8.8", True)


def test_dual_stack_destination_prefers_a_validated_ipv4_address():
    assert validate_destination(
        "https://example.org/", {"example.org"}, lambda host: ["2606:4700::1111", "8.8.8.8"]
    ) == Destination("example.org", 443, "8.8.8.8", True)


def test_configured_listing_deduplicates_candidates_and_removes_fragments():
    raw = b'<article><a href="/notice.pdf#one">Recruitment</a></article><article><a href="/notice.pdf">Duplicate</a></article><a href="//private.example.net/">Other</a>'
    items = discover(
        "html_listing",
        raw,
        "https://example.org/jobs",
        {"example.org"},
        {"listing": {"item_selector": "article", "link_selector": "a"}},
    )
    assert [(item.url, item.title, item.kind) for item in items] == [
        ("https://example.org/notice.pdf", "Recruitment", "document")
    ]


def test_robots_denial_prevents_page_request(monkeypatch):
    import io

    from jobsmitra_crawler.discovery import transport

    paths = []

    class HeaderResponse:
        status = 200

        def __init__(self):
            self.body = io.BytesIO(b"User-agent: *\nDisallow: /private\n")

        def getheader(self, _name, default=None):
            return default

        def read1(self, count):
            return self.body.read(count)

    class MockPinned:
        sock = None

        def __init__(self, destination, timeout):
            assert destination.address == "8.8.8.8"

        def request(self, method, path, *, headers):
            paths.append(path)

        def getresponse(self):
            return HeaderResponse()

        def close(self):
            pass

    monkeypatch.setattr(transport, "PinnedConnection", MockPinned)
    monkeypatch.setattr(transport, "resolve_host", lambda *args: ["8.8.8.8"])
    with pytest.raises(transport.FetchFailure, match="robots_denied"):
        transport.fetch(
            "https://example.org/private", {"example.org"}, "JobsMitraBot", 1024, 3, 250
        )
    assert paths == ["/robots.txt"]


def test_rss_and_json_candidates_stay_in_the_source_scope():
    rss = b"<rss><channel><item><title>Result</title><link>/result</link></item></channel></rss>"
    options = {"mapping": {"items": "results", "title": "name", "url": "href"}}
    items = discover("rss", rss, "https://example.org/", {"example.org"}, {})
    assert items[0].title == "Result"
    payload = b'{"results":[{"href":"/result","name":"Result"},{"href":"https://other.org/a","name":"Other"}]}'
    assert discover("json_api", payload, "https://example.org/", {"example.org"}, options) == items


def test_retry_after_is_bounded_and_invalid_values_are_ignored():
    from jobsmitra_crawler.discovery.transport import retry_delay

    assert retry_delay("120") == 120
    assert retry_delay("9999999") == 86400
    assert retry_delay("bad") is None


def test_freejobalert_rss_keeps_only_recognized_gujarat_recruiters():
    mixed_feed = b"""<rss><channel>
      <item><title>GPSC Engineer Recruitment</title><link>/articles/gpsc#notice</link>
        <description>The Gujarat Public Service Commission (GPSC) invites applications.</description></item>
      <item><title>GPSC Engineer Recruitment</title><link>/articles/gpsc</link>
        <description>Gujarat Public Service Commission (GPSC) invites applications.</description></item>
      <item><title>Gujarat Metro Rail Corporation Recruitment</title><link>/articles/gmrc</link></item>
      <item><title>SAIL Bokaro Recruitment</title><link>/articles/bokaro</link></item>
      <item><title>GPSCExam Recruitment</title><link>/articles/ambiguous</link></item>
      <item><title>GPSC Recruitment</title><link>/articles/goa</link>
        <description>Goa Public Service Commission has announced vacancies.</description></item>
      <item><title>Government Recruitment in Gujarat</title><link>/articles/unknown</link></item>
    </channel></rss>"""
    host = "www.freejobalert.com"
    items = discover("rss", mixed_feed, f"https://{host}/feed/", {host}, {})
    assert [item.url for item in items] == [
        f"https://{host}/articles/gpsc",
        f"https://{host}/articles/gmrc",
    ]

    other_host = "example.org"
    items = discover("rss", mixed_feed, f"https://{other_host}/feed/", {other_host}, {})
    assert len(items) == 6

    items = discover(
        "rss",
        mixed_feed,
        f"https://{host}/redirected-rss",
        {host},
        {},
        source_url=f"https://{host}/feed/",
    )
    assert len(items) == 2
