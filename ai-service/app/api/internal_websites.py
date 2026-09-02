from dataclasses import asdict

from fastapi import (
    APIRouter,
    Depends,
    HTTPException,
    status,
)

from app.core.security import verify_internal_api_key
from app.schemas.analysis import (
    AnalysisFinding,
    AnalysisSummary,
)
from app.schemas.seo import (
    WebsiteSeoRequest,
    WebsiteSeoResponse,
)
from app.schemas.website import (
    WebsiteCrawlRequest,
    WebsiteCrawlResponse,
)
from app.services.analyzers import (
    SeoAnalyzer,
    SeoPageDocument,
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
def analyze_website_seo(
    payload: WebsiteSeoRequest,
) -> WebsiteSeoResponse:
    report = SeoAnalyzer().analyze(
        base_url=str(payload.base_url),
        pages=[
            SeoPageDocument(
                url=str(page.url),
                html=page.html,
            )
            for page in payload.pages
        ],
        sitemap_urls=[
            str(sitemap_url)
            for sitemap_url in payload.sitemap_urls
        ],
    )

    return WebsiteSeoResponse(
        website_id=payload.website_id,
        scan_id=payload.scan_id,
        status="analyzed",
        analyzer="seo",
        page_count=len(payload.pages),
        summary=AnalysisSummary(
            **asdict(report.summary)
        ),
        findings=[
            AnalysisFinding(**asdict(finding))
            for finding in report.findings
        ],
    )
