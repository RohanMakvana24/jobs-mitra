"""JSON logs for crawler workers; never include credentials or source secrets."""

import logging

import structlog

from jobsmitra_crawler.config.settings import get_settings


def configure_logging() -> None:
    logging.basicConfig(level=get_settings().log_level.upper(), format="%(message)s")
    structlog.configure(
        processors=[
            structlog.processors.TimeStamper(fmt="iso"),
            structlog.processors.add_log_level,
            structlog.processors.JSONRenderer(),
        ],
        logger_factory=structlog.stdlib.LoggerFactory(),
    )
