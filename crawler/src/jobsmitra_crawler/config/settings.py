from functools import lru_cache

from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", extra="ignore")
    app_name: str = "JobsMitra Crawler"
    app_env: str = "local"
    log_level: str = "INFO"
    laravel_api_url: str = "http://127.0.0.1:8000/api/v1"
    laravel_internal_api_key: str = ""
    redis_url: str = "redis://127.0.0.1:6379/0"
    celery_broker_url: str = "redis://127.0.0.1:6379/1"
    celery_result_backend: str = "redis://127.0.0.1:6379/2"
    extraction_enabled: bool = False
    smc_auto_publish_enabled: bool = False
    gpsc_auto_publish_enabled: bool = False
    crawler_enabled: bool = False
    crawler_concurrency: int = Field(1, ge=1, le=8)
    crawler_request_timeout: int = Field(30, ge=1)
    crawler_max_retries: int = Field(3, ge=0)
    crawler_user_agent: str = "JobsMitraBot/1.0"


@lru_cache
def get_settings() -> Settings:
    return Settings()  # type: ignore[call-arg]  # Pydantic Settings supplies Field defaults.
