import json
import sys
from pathlib import Path

import httpx
import redis
from pydantic import ValidationError

from jobsmitra_crawler.config.settings import get_settings


def main() -> int:
    result: dict[str, object] = {"python": sys.version.split()[0]}
    try:
        settings = get_settings()
        result["configuration"] = "valid"
    except (ValidationError, ValueError):
        result["configuration"] = "invalid"
        print(json.dumps(result))
        return 1
    try:
        result["redis"] = (
            "connected"
            if redis.from_url(settings.redis_url, socket_timeout=2).ping()
            else "unavailable"
        )
    except (redis.RedisError, OSError):
        result["redis"] = "unavailable"
    try:
        response = httpx.get(f"{settings.laravel_api_url.rstrip('/')}/health", timeout=3)
        result["laravel_api"] = "connected" if response.status_code == 200 else "unavailable"
    except httpx.HTTPError:
        result["laravel_api"] = "unavailable"
    storage = Path(__file__).resolve().parents[2] / "storage"
    try:
        storage.mkdir(exist_ok=True)
        marker = storage / ".write-test"
        marker.write_text("ok", encoding="utf-8")
        marker.unlink()
        result["storage"] = "writable"
    except OSError:
        result["storage"] = "unavailable"
    print(json.dumps(result))
    return (
        0
        if all(
            result.get(key) in ("connected", "writable")
            for key in ("redis", "laravel_api", "storage")
        )
        else 1
    )


if __name__ == "__main__":
    raise SystemExit(main())
