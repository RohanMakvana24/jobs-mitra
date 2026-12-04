import pytest
from pydantic import ValidationError

from jobsmitra_crawler.config.source_contract import CrawlerConfiguration, Source


@pytest.mark.parametrize("override", [{"execution_enabled": True}, {"schema_version": 2}])
def test_unsupported_execution_and_version(override):
    data = {"schema_version": 1, "execution_enabled": False, "adapters": [], "sources": []}
    with pytest.raises(ValidationError):
        CrawlerConfiguration.model_validate(data | override)


def test_disabled_empty_configuration():
    assert (
        CrawlerConfiguration.model_validate(
            {"schema_version": 1, "execution_enabled": False, "adapters": [], "sources": []}
        ).sources
        == ()
    )


@pytest.mark.parametrize("endpoint", ["https://elsewhere.test/a", "https://sample.test:8000/a"])
def test_endpoints_remain_in_scope(endpoint):
    with pytest.raises(ValidationError):
        Source.model_validate(
            {
                "id": 1,
                "configuration_version": 1,
                "base_url": "https://sample.test",
                "allowed_domains": ["sample.test"],
                "schedule": {"mode": "manual", "interval_minutes": 15},
                "endpoints": [
                    {"id": 1, "url": endpoint, "endpoint_type": "latest", "adapter": "rss"}
                ],
            }
        )
