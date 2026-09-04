from fastapi import (
    APIRouter,
    Depends,
    HTTPException,
    status,
)

from app.core.security import verify_internal_api_key
from app.schemas.website import (
    WebsiteAccessibilityRequest,
    WebsiteAccessibilityResponse,
    WebsiteCrawlRequest,
    WebsiteCrawlResponse,
    WebsitePerformanceRequest,
    WebsitePerformanceResponse,
    WebsiteSecurityRequest,
    WebsiteSecurityResponse,
    WebsiteSeoRequest,
    WebsiteSeoResponse,
)
from app.services.analyzers import (
    AccessibilityAnalyzer,
    PerformanceAnalyzer,
    SecurityAnalyzer,
    SeoAnalyzer,
)
from app.services.crawler import (
    RedirectLimitExceededError,
    RobotsTxtDeniedError,
    UnsafeUrlError,
    WebsiteCrawler,
    WebsiteCrawlerError,
)


router = APIRouter(
    prefix="/internal/websites",
    tags=["Internal Websites"],
    dependencies=[Depends(verify_internal_api_key)],
)


@router.post(
    "/crawl",
    response_model=WebsiteCrawlResponse,
)
async def crawl_website(
    payload: WebsiteCrawlRequest,
) -> WebsiteCrawlResponse:
    crawler = WebsiteCrawler(
        max_pages=payload.max_pages,
        request_delay_ms=payload.request_delay_ms,
        timeout_seconds=payload.timeout_seconds,
    )

    try:
        pages = await crawler.crawl(
            str(payload.base_url)
        )
    except UnsafeUrlError as exception:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=str(exception),
        ) from exception
    except RobotsTxtDeniedError as exception:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail=str(exception),
        ) from exception
    except RedirectLimitExceededError as exception:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exception),
        ) from exception
    except WebsiteCrawlerError as exception:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exception),
        ) from exception
    except ValueError as exception:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exception),
        ) from exception

    return WebsiteCrawlResponse(
        website_id=payload.website_id,
        scan_id=payload.scan_id,
        status="crawled",
        page_count=len(pages),
        pages=pages,
    )

@router.post(
    "/seo",
    response_model=WebsiteSeoResponse,
)
async def analyze_website_seo(
    payload: WebsiteSeoRequest,
) -> WebsiteSeoResponse:
    analyzer = SeoAnalyzer()

    result = analyzer.analyze(
        payload.html,
        sitemap_exists=payload.sitemap_exists,
    )

    return WebsiteSeoResponse(
        website_id=payload.website_id,
        scan_id=payload.scan_id,
        url=str(payload.url),
        status="analyzed",
        **result,
    )

@router.post(
    "/security",
    response_model=WebsiteSecurityResponse,
)
async def analyze_website_security(
    payload: WebsiteSecurityRequest,
) -> WebsiteSecurityResponse:
    analyzer = SecurityAnalyzer()

    result = analyzer.analyze(
        url=str(payload.url),
        headers=payload.headers,
        cookies=[
            cookie.model_dump()
            for cookie in payload.cookies
        ],
        ssl_valid=payload.ssl_valid,
    )

    return WebsiteSecurityResponse(
        website_id=payload.website_id,
        scan_id=payload.scan_id,
        url=str(payload.url),
        status="analyzed",
        **result,
    )

@router.post(
    "/performance",
    response_model=WebsitePerformanceResponse,
)
async def analyze_website_performance(
    payload: WebsitePerformanceRequest,
) -> WebsitePerformanceResponse:
    analyzer = PerformanceAnalyzer()

    result = analyzer.analyze(
        page_size_bytes=payload.page_size_bytes,
        request_count=payload.request_count,
        response_time_ms=(
            payload.response_time_ms
        ),
        images=[
            image.model_dump()
            for image in payload.images
        ],
    )

    return WebsitePerformanceResponse(
        website_id=payload.website_id,
        scan_id=payload.scan_id,
        url=str(payload.url),
        status="analyzed",
        **result,
    )

@router.post(
    "/accessibility",
    response_model=WebsiteAccessibilityResponse,
)
async def analyze_website_accessibility(
    payload: WebsiteAccessibilityRequest,
) -> WebsiteAccessibilityResponse:
    analyzer = AccessibilityAnalyzer()

    result = analyzer.analyze(
        html=payload.html,
        contrast_samples=[
            sample.model_dump()
            for sample
            in payload.contrast_samples
        ],
    )

    return WebsiteAccessibilityResponse(
        website_id=payload.website_id,
        scan_id=payload.scan_id,
        url=str(payload.url),
        status="analyzed",
        **result,
    )