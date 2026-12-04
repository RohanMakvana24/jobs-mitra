from celery import Celery

from jobsmitra_crawler.config.settings import get_settings
from jobsmitra_crawler.discovery.worker import poll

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


@app.task(name="jobsmitra_crawler.diagnostic_ping")
def diagnostic_ping() -> str:
    return "pong"


@app.task(name="jobsmitra_crawler.poll", ignore_result=True, time_limit=45, expires=25)
def poll_approved_crawls() -> str:
    return poll(settings)
