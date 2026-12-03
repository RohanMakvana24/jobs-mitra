from functools import lru_cache

from pydantic import Field, model_validator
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
    ai_base_url: str = "http://127.0.0.1:20128/v1"
    ai_api_key: str = ""
    ai_model: str = "jobsmitra-extraction"
    ai_timeout: int = Field(120, ge=1)
    ai_max_retries: int = Field(3, ge=0)
    ai_enabled: bool = False
    crawler_enabled: bool = False
    crawler_concurrency: int = Field(1, ge=1, le=8)
    crawler_request_timeout: int = Field(30, ge=1)
    crawler_max_retries: int = Field(3, ge=0)
    crawler_user_agent: str = "JobsMitraBot/1.0"

    @model_validator(mode="after")
    def validate_ai_key(self) -> "Settings":
        if self.ai_enabled and not self.ai_api_key:
            raise ValueError("AI_API_KEY is required when AI_ENABLED=true")
        return self


@lru_cache
def get_settings() -> Settings:
    return Settings()  # type: ignore[call-arg]  # Pydantic Settings supplies Field defaults.
