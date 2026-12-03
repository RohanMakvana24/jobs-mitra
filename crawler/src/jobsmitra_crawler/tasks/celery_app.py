from celery import Celery

from jobsmitra_crawler.config.settings import get_settings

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
app.conf.beat_schedule = {}


@app.task(name="jobsmitra_crawler.diagnostic_ping")
def diagnostic_ping() -> str:
    return "pong"
