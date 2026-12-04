"""Bounded HTTP transport that pins every connection to a checked address."""

import http.client
import ipaddress
import json
import re
import socket
import ssl
import subprocess
import sys
from collections.abc import Callable
from dataclasses import dataclass
from datetime import UTC, datetime
from email.utils import parsedate_to_datetime
from time import monotonic, sleep
from urllib.parse import urljoin, urlsplit
from urllib.robotparser import RobotFileParser


@dataclass(frozen=True)
class Destination:
    host: str
    port: int
    address: str
    https: bool


class FetchFailure(Exception):
    """Carries only a safe classification across the worker API."""

    def __init__(self, code: str, retry_after_seconds: int | None = None):
        super().__init__(code)
        self.retry_after_seconds = retry_after_seconds


def retry_delay(value: str | None) -> int | None:
    if not value:
        return None
    try:
        if value.isascii() and value.isdecimal() and len(value) <= 8:
            return min(int(value), 86400)
        date = parsedate_to_datetime(value)
        if date.tzinfo is None:
            date = date.replace(tzinfo=UTC)
        return min(86400, max(0, int((date - datetime.now(UTC)).total_seconds())))
    except (TypeError, ValueError, OverflowError):
        return None


def url_scope(url: str, allowed: set[str]) -> tuple[str, int, bool]:
    if len(url) > 2048 or re.search(r"[\x00-\x20\x7f\\]|%0[ad]", url, re.IGNORECASE):
        raise ValueError("Invalid URL")
    parts = urlsplit(url)
    host = parts.hostname or ""
    https = parts.scheme == "https"
    port = 443 if https else 80
    if (
        parts.scheme not in {"http", "https"}
        or parts.username is not None
        or parts.password is not None
        or parts.port not in (None, port)
        or host not in allowed
        or not re.fullmatch(r"(?:[a-z0-9-]+\.)+[a-z][a-z0-9-]*", host)
    ):
        raise ValueError("Destination outside approved scope")
    return host, port, https


def validate_destination(
    url: str, allowed: set[str], resolve: Callable[[str], list[str]]
) -> Destination:
    host, port, https = url_scope(url, allowed)
    addresses = list(dict.fromkeys(resolve(host)))
    if not 0 < len(addresses) <= 32:
        raise ValueError("No usable DNS addresses")
    for address in addresses:
        ip = ipaddress.ip_address(address)
        if not ip.is_global or ip.is_multicast:
            raise ValueError("Restricted IP")
        if isinstance(ip, ipaddress.IPv6Address) and (
            ip not in ipaddress.ip_network("2000::/3")
            or ip in ipaddress.ip_network("2002::/16")
            or ip in ipaddress.ip_network("2001::/23")
            or ip in ipaddress.ip_network("3fff::/20")
        ):
            raise ValueError("Restricted IPv6")
    # Prefer IPv4 when both families pass policy. Some worker hosts lack IPv6 routing.
    address = next((address for address in addresses if ":" not in address), addresses[0])
    return Destination(host, port, address, https)


def resolve_host(host: str, timeout: float) -> list[str]:
    command = [
        sys.executable,
        "-I",
        "-c",
        "import json,socket,sys; print(json.dumps(list({a[4][0] for a in socket.getaddrinfo(sys.argv[1],None,type=socket.SOCK_STREAM)})))",
        host,
    ]
    result = subprocess.run(command, capture_output=True, check=True, timeout=timeout)
    addresses: list[str] = json.loads(result.stdout)
    return addresses


class PinnedConnection(http.client.HTTPConnection):
    def __init__(self, destination: Destination, timeout: float):
        super().__init__(destination.host, destination.port, timeout=timeout)
        self.destination = destination

    def connect(self) -> None:
        destination = self.destination
        raw = socket.create_connection((destination.address, destination.port), self.timeout)
        try:
            self.sock = (
                ssl.create_default_context().wrap_socket(raw, server_hostname=destination.host)
                if destination.https
                else raw
            )
        except BaseException:
            raw.close()
            raise


@dataclass(frozen=True)
class Response:
    url: str
    status: int
    body: bytes
    retry_after_seconds: int | None = None


def fetch(
    url: str, allowed: set[str], user_agent: str, max_bytes: int, timeout: int, delay_ms: int
) -> Response:
    """Fetch an approved page after checking each destination's robots policy."""
    deadline = monotonic() + min(timeout, 30)
    robots: dict[tuple[str, int, bool], RobotFileParser] = {}

    def remaining() -> float:
        seconds = deadline - monotonic()
        if seconds <= 0:
            raise FetchFailure("timeout")
        return seconds

    def request(target: str, limit: int) -> tuple[Response, str | None]:
        destination = validate_destination(
            target, allowed, lambda hostname: resolve_host(hostname, min(2.0, remaining()))
        )
        connection = PinnedConnection(destination, min(3.0, remaining()))
        parts = urlsplit(target)
        path = parts.path or "/"
        if parts.query:
            path += "?" + parts.query
        try:
            connection.request(
                "GET",
                path,
                headers={
                    "User-Agent": user_agent,
                    "Accept-Encoding": "identity",
                    "Connection": "close",
                },
            )
            raw = connection.getresponse()
            location = raw.getheader("Location")
            if not 200 <= raw.status < 300:
                return Response(
                    target, raw.status, b"", retry_delay(raw.getheader("Retry-After"))
                ), location
            if raw.getheader("Content-Encoding", "identity").lower() != "identity":
                raise FetchFailure("invalid_content")
            body = bytearray()
            while True:
                if connection.sock:
                    connection.sock.settimeout(min(3.0, remaining()))
                remaining()
                chunk = raw.read1(min(8192, limit + 1 - len(body)))
                if not chunk:
                    break
                body.extend(chunk)
                if len(body) > limit:
                    raise FetchFailure("invalid_content")
            return Response(target, raw.status, bytes(body)), location
        finally:
            connection.close()

    try:
        for _ in range(3):
            scope = url_scope(url, allowed)
            if scope not in robots:
                origin = urlsplit(url)
                robots_url = f"{origin.scheme}://{origin.netloc}/robots.txt"
                policy, _ = request(robots_url, 128_000)
                parser = RobotFileParser()
                if policy.status == 404:
                    parser.parse([])
                elif policy.status == 200:
                    parser.parse(policy.body.decode("utf-8", errors="replace").splitlines())
                elif policy.status == 429 or policy.status >= 500:
                    raise FetchFailure(
                        "http_429" if policy.status == 429 else "http_5xx",
                        policy.retry_after_seconds,
                    )
                else:
                    raise FetchFailure("robots_denied")
                robots[scope] = parser
            parser = robots[scope]
            if not parser.can_fetch(user_agent, url):
                raise FetchFailure("robots_denied")
            rate = parser.request_rate(user_agent)
            pause = max(
                delay_ms / 1000,
                float(parser.crawl_delay(user_agent) or 0),
                rate.seconds / rate.requests if rate and rate.requests else 0,
            )
            if pause >= remaining():
                raise FetchFailure("timeout")

            sleep(pause)
            response, location = request(url, max_bytes)
            if 200 <= response.status < 300:
                return response
            if response.status in {301, 302, 303, 307, 308} and location:
                if re.search(r"[\x00-\x20\x7f\\]", location):
                    raise FetchFailure("policy")
                target = urljoin(url, location)
                if scope[2] and urlsplit(target).scheme != "https":
                    raise FetchFailure("policy")
                url = target
                continue
            code = response.status
            raise FetchFailure(
                f"http_{code}"
                if code in {401, 403, 404, 429}
                else "http_5xx"
                if code >= 500
                else "invalid_content",
                response.retry_after_seconds,
            )
        raise FetchFailure("policy")
    except (TimeoutError, subprocess.TimeoutExpired) as exc:
        raise FetchFailure("timeout") from exc
    except (OSError, subprocess.CalledProcessError, http.client.HTTPException) as exc:
        raise FetchFailure("network") from exc
    except ValueError as exc:
        raise FetchFailure("policy") from exc
