from jobsmitra_crawler.config.settings import Settings
from jobsmitra_crawler.tasks.celery_app import diagnostic_ping


def test_safe_defaults() -> None:
    settings = Settings(_env_file=None)
    assert not settings.extraction_enabled
    assert not settings.crawler_enabled
    assert diagnostic_ping() == "pong"
