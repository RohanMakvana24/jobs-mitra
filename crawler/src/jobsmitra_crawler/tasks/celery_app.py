from celery import Celery

from jobsmitra_crawler.config.settings import get_settings
from jobsmitra_crawler.discovery.gpsc import poll as poll_gpsc
from jobsmitra_crawler.discovery.smc import poll as poll_smc
from jobsmitra_crawler.discovery.worker import poll
from jobsmitra_crawler.extractors.worker import poll as poll_extraction

settings = get_settings()
app = Celery(
    "jobsmitra_crawler", broker=settings.celery_broker_url, backend=settings.celery_result_backend
)
app.conf.update(
    task_default_queue="jobsmitra_crawler_default",
    task_serializer="json",
    accept_content=["json"],
    result_serializer="json",
    timezone="UTC",
    broker_connection_retry_on_startup=True,
)
app.conf.beat_schedule = (
    {"poll-approved-crawls": {"task": "jobsmitra_crawler.poll", "schedule": 30.0}}
    if settings.crawler_enabled
    else {}
)
if settings.crawler_enabled and settings.gpsc_auto_publish_enabled:
    app.conf.beat_schedule["poll-official-gpsc"] = {
        "task": "jobsmitra_crawler.gpsc",
        "schedule": 3600.0,
    }
if settings.crawler_enabled and settings.smc_auto_publish_enabled:
    app.conf.beat_schedule["poll-official-smc"] = {
        "task": "jobsmitra_crawler.smc",
        "schedule": 3600.0,
    }
if settings.extraction_enabled:
    app.conf.beat_schedule["poll-notice-extraction"] = {
        "task": "jobsmitra_crawler.extract",
        "schedule": 60.0,
    }


@app.task(name="jobsmitra_crawler.diagnostic_ping")
def diagnostic_ping() -> str:
    return "pong"


@app.task(name="jobsmitra_crawler.poll", ignore_result=True, time_limit=45, expires=25)
def poll_approved_crawls() -> str:
    return poll(settings)


@app.task(name="jobsmitra_crawler.extract", ignore_result=True, time_limit=145, expires=50)
def poll_notice_extraction() -> str:
    return poll_extraction(settings)


@app.task(name="jobsmitra_crawler.gpsc", ignore_result=True, time_limit=45, expires=90)
def poll_gpsc_recruitments() -> dict[str, int]:
    if not settings.crawler_enabled or not settings.gpsc_auto_publish_enabled:
        return {"submitted": 0, "created": 0}
    return poll_gpsc(settings)


@app.task(name="jobsmitra_crawler.smc", ignore_result=True, time_limit=45, expires=90)
def poll_smc_recruitments() -> dict[str, int]:
    if not settings.crawler_enabled or not settings.smc_auto_publish_enabled:
        return {"submitted": 0, "created": 0}
    return poll_smc(settings)
