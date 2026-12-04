"""Phase 06 configuration boundary. No network client or execution lifecycle."""

from typing import Annotated, Literal, Protocol

from pydantic import BaseModel, ConfigDict, Field, HttpUrl, model_validator


class ConfigurationModel(BaseModel):
    model_config = ConfigDict(extra="forbid", frozen=True)


class Adapter(ConfigurationModel):
    id: str
    name: str
    content_formats: tuple[str, ...]
    required_fields: tuple[str, ...]
    optional_fields: tuple[str, ...]
    schema_version: Literal[1]
    status: Literal["planned"]
    pagination_types: tuple[str, ...]
    requires_browser: bool
    resource_requirements: str
    production_enabled: Literal[False]


class Schedule(ConfigurationModel):
    mode: Literal["interval", "manual"]
    interval_minutes: Annotated[int, Field(ge=15, le=10080)]
    jitter_seconds: Annotated[int, Field(ge=0, le=900)] = 0


class Endpoint(ConfigurationModel):
    id: Annotated[int, Field(gt=0)]
    url: HttpUrl
    endpoint_type: str
    adapter: str
    interval_minutes: Annotated[int, Field(ge=15, le=10080)] | None = None


class Source(ConfigurationModel):
    id: Annotated[int, Field(gt=0)]
    configuration_version: Annotated[int, Field(gt=0)]
    base_url: HttpUrl
    allowed_domains: Annotated[tuple[str, ...], Field(min_length=1)]
    schedule: Schedule
    endpoints: tuple[Endpoint, ...]

    @model_validator(mode="after")
    def validate_urls(self) -> "Source":
        for url in (self.base_url, *(endpoint.url for endpoint in self.endpoints)):
            if (
                url.host not in self.allowed_domains
                or url.username is not None
                or url.password is not None
                or url.port != (443 if url.scheme == "https" else 80)
            ):
                raise ValueError("URL is outside the configured source scope")
        return self


class CrawlerConfiguration(ConfigurationModel):
    schema_version: Literal[1]
    execution_enabled: Literal[False]
    adapters: tuple[Adapter, ...]
    sources: tuple[Source, ...]

    @model_validator(mode="after")
    def validate_adapters(self) -> "CrawlerConfiguration":
        identifiers = {adapter.id for adapter in self.adapters}
        if len(identifiers) != len(self.adapters):
            raise ValueError("Duplicate adapter identifiers")
        if any(
            endpoint.adapter not in identifiers
            for source in self.sources
            for endpoint in source.endpoints
        ):
            raise ValueError("Unknown adapter")
        return self


class ConfigurationReader(Protocol):
    """Transport contract for a future authenticated, scoped, internal API client."""

    def get_configuration(self) -> CrawlerConfiguration: ...
