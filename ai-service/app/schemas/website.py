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

class WebsiteSeoRequest(BaseModel):
    website_id: int = Field(gt=0)
    scan_id: int = Field(gt=0)
    url: AnyHttpUrl

    html: str = Field(
        min_length=1,
        max_length=2_000_000,
    )

    sitemap_exists: bool | None = None


class SeoIssueResponse(BaseModel):
    code: str
    severity: Literal[
        "low",
        "medium",
        "high",
    ]
    message: str


class WebsiteSeoResponse(BaseModel):
    website_id: int
    scan_id: int
    url: str
    status: Literal["analyzed"]

    score: int = Field(
        ge=0,
        le=100,
    )

    title: str | None = None
    meta_description: str | None = None

    h1_count: int = Field(ge=0)
    h2_count: int = Field(ge=0)

    canonical_url: str | None = None

    image_count: int = Field(ge=0)
    images_without_alt: int = Field(ge=0)

    open_graph_tags: list[str]
    sitemap_exists: bool | None = None
    issues: list[SeoIssueResponse]


class SecurityCookieInput(BaseModel):
    name: str = Field(
        min_length=1,
        max_length=255,
    )

    secure: bool = False
    http_only: bool = False

    same_site: Literal[
        "strict",
        "lax",
        "none",
    ] | None = None


class WebsiteSecurityRequest(BaseModel):
    website_id: int = Field(gt=0)
    scan_id: int = Field(gt=0)
    url: AnyHttpUrl

    ssl_valid: bool | None = None

    headers: dict[str, str] = Field(
        default_factory=dict,
    )

    cookies: list[
        SecurityCookieInput
    ] = Field(
        default_factory=list,
        max_length=100,
    )


class SecurityIssueResponse(BaseModel):
    code: str

    severity: Literal[
        "low",
        "medium",
        "high",
    ]

    message: str


class WebsiteSecurityResponse(BaseModel):
    website_id: int
    scan_id: int
    url: str
    status: Literal["analyzed"]

    score: int = Field(
        ge=0,
        le=100,
    )

    uses_https: bool
    ssl_valid: bool | None = None

    security_headers: dict[str, bool]

    cookie_count: int = Field(ge=0)

    issues: list[
        SecurityIssueResponse
    ]

class PerformanceImageInput(BaseModel):
    url: AnyHttpUrl

    size_bytes: int = Field(
        ge=0,
    )


class WebsitePerformanceRequest(BaseModel):
    website_id: int = Field(gt=0)
    scan_id: int = Field(gt=0)
    url: AnyHttpUrl

    page_size_bytes: int = Field(
        ge=0,
    )

    request_count: int = Field(
        ge=0,
    )

    response_time_ms: float = Field(
        ge=0,
    )

    images: list[
        PerformanceImageInput
    ] = Field(
        default_factory=list,
        max_length=500,
    )


class PerformanceIssueResponse(BaseModel):
    code: str

    severity: Literal[
        "low",
        "medium",
        "high",
    ]

    message: str


class PerformanceImageResponse(BaseModel):
    url: str

    size_bytes: int = Field(
        ge=0,
    )


class WebsitePerformanceResponse(BaseModel):
    website_id: int
    scan_id: int
    url: str
    status: Literal["analyzed"]

    score: int = Field(
        ge=0,
        le=100,
    )

    page_size_bytes: int = Field(
        ge=0,
    )

    request_count: int = Field(
        ge=0,
    )

    response_time_ms: float = Field(
        ge=0,
    )

    image_count: int = Field(ge=0)
    large_image_count: int = Field(ge=0)

    large_images: list[
        PerformanceImageResponse
    ]

    issues: list[
        PerformanceIssueResponse
    ]

class AccessibilityContrastSampleInput(
    BaseModel
):
    name: str = Field(
        min_length=1,
        max_length=255,
    )

    foreground: str = Field(
        pattern=(
            r"^#(?:[0-9a-fA-F]{3}|"
            r"[0-9a-fA-F]{6})$"
        ),
    )

    background: str = Field(
        pattern=(
            r"^#(?:[0-9a-fA-F]{3}|"
            r"[0-9a-fA-F]{6})$"
        ),
    )

    large_text: bool = False


class WebsiteAccessibilityRequest(BaseModel):
    website_id: int = Field(gt=0)
    scan_id: int = Field(gt=0)
    url: AnyHttpUrl

    html: str = Field(
        min_length=1,
        max_length=2_000_000,
    )

    contrast_samples: list[
        AccessibilityContrastSampleInput
    ] = Field(
        default_factory=list,
        max_length=100,
    )


class AccessibilityIssueResponse(BaseModel):
    code: str

    severity: Literal[
        "low",
        "medium",
        "high",
    ]

    message: str


class SkippedHeadingLevelResponse(BaseModel):
    from_level: int = Field(
        ge=1,
        le=6,
    )

    to_level: int = Field(
        ge=1,
        le=6,
    )


class ContrastResultResponse(BaseModel):
    name: str
    foreground: str
    background: str
    large_text: bool

    ratio: float = Field(ge=0)
    required_ratio: float = Field(ge=0)

    passes: bool


class WebsiteAccessibilityResponse(BaseModel):
    website_id: int
    scan_id: int
    url: str
    status: Literal["analyzed"]

    score: int = Field(
        ge=0,
        le=100,
    )

    language: str | None = None

    image_count: int = Field(ge=0)
    images_without_alt: int = Field(ge=0)

    form_control_count: int = Field(ge=0)
    unlabeled_form_controls: int = Field(
        ge=0,
    )

    heading_levels: list[int]

    skipped_heading_levels: list[
        SkippedHeadingLevelResponse
    ]

    contrast_results: list[
        ContrastResultResponse
    ]

    issues: list[
        AccessibilityIssueResponse
    ]