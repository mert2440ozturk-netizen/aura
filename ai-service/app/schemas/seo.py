from typing import Literal

from pydantic import AnyHttpUrl, BaseModel, Field

from app.schemas.analysis import (
    AnalysisFinding,
    AnalysisSummary,
)


class SeoPageInput(BaseModel):
    url: AnyHttpUrl
    html: str = Field(max_length=2_000_000)


class WebsiteSeoRequest(BaseModel):
    website_id: int = Field(gt=0)
    scan_id: int = Field(gt=0)
    base_url: AnyHttpUrl
    pages: list[SeoPageInput] = Field(
        min_length=1,
        max_length=100,
    )
    sitemap_urls: list[AnyHttpUrl] = Field(
        default_factory=list,
        max_length=20,
    )


class WebsiteSeoResponse(BaseModel):
    website_id: int
    scan_id: int
    status: Literal["analyzed"]
    analyzer: Literal["seo"]
    page_count: int = Field(ge=1)
    summary: AnalysisSummary
    findings: list[AnalysisFinding]
