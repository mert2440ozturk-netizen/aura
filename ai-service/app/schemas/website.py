from typing import Literal

from pydantic import AnyHttpUrl, BaseModel, Field


class WebsiteCrawlRequest(BaseModel):
    website_id: int = Field(gt=0)
    scan_id: int = Field(gt=0)
    base_url: AnyHttpUrl

    max_pages: int = Field(
        default=20,
        ge=1,
        le=100,
    )

    request_delay_ms: int = Field(
        default=500,
        ge=100,
        le=10000,
    )

    timeout_seconds: int = Field(
        default=10,
        ge=1,
        le=30,
    )


class CrawledPageResponse(BaseModel):
    url: str
    status_code: int | None = Field(
        default=None,
        ge=100,
        le=599,
    )
    response_time_ms: float | None = Field(
        default=None,
        ge=0,
    )
    content_type: str | None = None
    error: str | None = None


class WebsiteCrawlResponse(BaseModel):
    website_id: int
    scan_id: int
    status: Literal["crawled"]
    page_count: int = Field(ge=0)
    pages: list[CrawledPageResponse]