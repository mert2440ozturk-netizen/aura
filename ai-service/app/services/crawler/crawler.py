import asyncio
from collections import deque
from dataclasses import dataclass
from html.parser import HTMLParser
from time import perf_counter
from urllib.parse import (
    urljoin,
    urlsplit,
    urlunsplit,
)
from urllib.robotparser import RobotFileParser

import httpx

from app.schemas.website import CrawledPageResponse
from app.services.crawler.security import (
    UnsafeUrlError,
    normalize_url,
    same_origin,
    validate_public_url,
)


USER_AGENT_TOKEN = "AURAWebsiteCrawler"
USER_AGENT_HEADER = "AURAWebsiteCrawler/1.0"
MAX_REDIRECTS = 5
MAX_TEXT_CHARACTERS = 2_000_000

REDIRECT_STATUS_CODES = {
    301,
    302,
    303,
    307,
    308,
}

HTML_CONTENT_TYPES = {
    "text/html",
    "application/xhtml+xml",
}


class WebsiteCrawlerError(RuntimeError):
    pass


class RobotsTxtDeniedError(WebsiteCrawlerError):
    pass


class RedirectLimitExceededError(WebsiteCrawlerError):
    pass


@dataclass
class FetchResult:
    url: str
    status_code: int | None
    response_time_ms: float
    content_type: str | None
    text: str | None
    error: str | None


class LinkExtractor(HTMLParser):
    def __init__(self) -> None:
        super().__init__()
        self.links: list[str] = []

    def handle_starttag(
        self,
        tag: str,
        attrs: list[tuple[str, str | None]],
    ) -> None:
        if tag.lower() != "a":
            return

        for name, value in attrs:
            if (
                name.lower() == "href"
                and value is not None
            ):
                self.links.append(value)
                break


class WebsiteCrawler:
    def __init__(
        self,
        *,
        max_pages: int,
        request_delay_ms: int,
        timeout_seconds: int,
    ) -> None:
        if max_pages < 1:
            raise ValueError(
                "max_pages must be greater than zero."
            )

        if request_delay_ms < 0:
            raise ValueError(
                "request_delay_ms cannot be negative."
            )

        if timeout_seconds < 1:
            raise ValueError(
                "timeout_seconds must be greater than zero."
            )

        self.max_pages = max_pages
        self.request_delay_seconds = (
            request_delay_ms / 1000
        )
        self.timeout_seconds = timeout_seconds
        self._last_request_started_at: float | None = None

    async def crawl(
        self,
        base_url: str,
    ) -> list[CrawledPageResponse]:
        safe_base_url = await asyncio.to_thread(
            validate_public_url,
            base_url,
        )

        timeout = httpx.Timeout(
            self.timeout_seconds
        )

        async with httpx.AsyncClient(
            timeout=timeout,
            follow_redirects=False,
            headers={
                "User-Agent": USER_AGENT_HEADER,
                "Accept": (
                    "text/html,application/xhtml+xml,"
                    "text/plain;q=0.8,*/*;q=0.5"
                ),
            },
        ) as client:
            robots_parser = await self._load_robots(
                client,
                safe_base_url,
            )

            if not robots_parser.can_fetch(
                USER_AGENT_TOKEN,
                safe_base_url,
            ):
                raise RobotsTxtDeniedError(
                    (
                        "robots.txt does not allow crawling "
                        "the requested URL."
                    )
                )

            return await self._crawl_pages(
                client,
                robots_parser,
                safe_base_url,
            )

    async def _crawl_pages(
        self,
        client: httpx.AsyncClient,
        robots_parser: RobotFileParser,
        base_url: str,
    ) -> list[CrawledPageResponse]:
        queue: deque[str] = deque([base_url])
        queued_urls = {base_url}
        pages: list[CrawledPageResponse] = []

        max_queued_urls = self.max_pages * 10

        while queue and len(pages) < self.max_pages:
            current_url = queue.popleft()

            if not robots_parser.can_fetch(
                USER_AGENT_TOKEN,
                current_url,
            ):
                continue

            result = await self._fetch(
                client,
                current_url,
            )

            pages.append(
                CrawledPageResponse(
                    url=result.url,
                    status_code=result.status_code,
                    response_time_ms=(
                        result.response_time_ms
                    ),
                    content_type=result.content_type,
                    error=result.error,
                )
            )

            if not self._contains_html(result):
                continue

            for discovered_url in self._extract_links(
                result.url,
                result.text or "",
            ):
                try:
                    normalized_url = normalize_url(
                        discovered_url
                    )
                except UnsafeUrlError:
                    continue

                if not same_origin(
                    base_url,
                    normalized_url,
                ):
                    continue

                if normalized_url in queued_urls:
                    continue

                if len(queued_urls) >= max_queued_urls:
                    break

                queued_urls.add(normalized_url)
                queue.append(normalized_url)

        return pages

    async def _load_robots(
        self,
        client: httpx.AsyncClient,
        base_url: str,
    ) -> RobotFileParser:
        parsed_base_url = urlsplit(base_url)

        robots_url = urlunsplit(
            (
                parsed_base_url.scheme,
                parsed_base_url.netloc,
                "/robots.txt",
                "",
                "",
            )
        )

        parser = RobotFileParser()
        parser.set_url(robots_url)

        result = await self._fetch(
            client,
            robots_url,
        )

        if result.error is not None:
            parser.allow_all = True
            return parser

        if result.status_code in {401, 403}:
            parser.disallow_all = True
            return parser

        if (
            result.status_code is not None
            and 200 <= result.status_code < 300
            and result.text is not None
        ):
            parser.parse(
                result.text.splitlines()
            )
            return parser

        parser.allow_all = True

        return parser

    async def _fetch(
        self,
        client: httpx.AsyncClient,
        url: str,
    ) -> FetchResult:
        current_url = url
        total_response_time_ms = 0.0

        for redirect_count in range(
            MAX_REDIRECTS + 1
        ):
            safe_url = await asyncio.to_thread(
                validate_public_url,
                current_url,
            )

            await self._respect_request_delay()

            started_at = perf_counter()

            try:
                response = await client.get(safe_url)
            except httpx.TimeoutException:
                elapsed_ms = (
                    perf_counter() - started_at
                ) * 1000

                return FetchResult(
                    url=safe_url,
                    status_code=None,
                    response_time_ms=round(
                        total_response_time_ms
                        + elapsed_ms,
                        2,
                    ),
                    content_type=None,
                    text=None,
                    error="Request timed out.",
                )
            except httpx.RequestError as exception:
                elapsed_ms = (
                    perf_counter() - started_at
                ) * 1000

                return FetchResult(
                    url=safe_url,
                    status_code=None,
                    response_time_ms=round(
                        total_response_time_ms
                        + elapsed_ms,
                        2,
                    ),
                    content_type=None,
                    text=None,
                    error=str(exception),
                )

            elapsed_ms = (
                perf_counter() - started_at
            ) * 1000

            total_response_time_ms += elapsed_ms

            if (
                response.status_code
                in REDIRECT_STATUS_CODES
                and response.headers.get("location")
            ):
                if redirect_count >= MAX_REDIRECTS:
                    raise RedirectLimitExceededError(
                        (
                            "Website exceeded the maximum "
                            "redirect limit."
                        )
                    )

                current_url = urljoin(
                    safe_url,
                    response.headers["location"],
                )

                # Bir sonraki döngünün başında redirect
                # hedefi yeniden SSRF kontrolünden geçer.
                continue

            content_type = (
                response.headers
                .get("content-type", "")
                .split(";", maxsplit=1)[0]
                .strip()
                .lower()
                or None
            )

            text = None

            if (
                content_type is not None
                and (
                    content_type.startswith("text/")
                    or content_type
                    == "application/xhtml+xml"
                )
            ):
                text = response.text[
                    :MAX_TEXT_CHARACTERS
                ]

            return FetchResult(
                url=str(response.url),
                status_code=response.status_code,
                response_time_ms=round(
                    total_response_time_ms,
                    2,
                ),
                content_type=content_type,
                text=text,
                error=None,
            )

        raise RedirectLimitExceededError(
            "Website exceeded the maximum redirect limit."
        )

    async def _respect_request_delay(self) -> None:
        if self._last_request_started_at is not None:
            elapsed_seconds = (
                perf_counter()
                - self._last_request_started_at
            )

            remaining_delay = (
                self.request_delay_seconds
                - elapsed_seconds
            )

            if remaining_delay > 0:
                await asyncio.sleep(
                    remaining_delay
                )

        self._last_request_started_at = perf_counter()

    @staticmethod
    def _contains_html(
        result: FetchResult,
    ) -> bool:
        return (
            result.error is None
            and result.status_code is not None
            and 200 <= result.status_code < 300
            and result.content_type
            in HTML_CONTENT_TYPES
            and result.text is not None
        )

    @staticmethod
    def _extract_links(
        page_url: str,
        html: str,
    ) -> list[str]:
        extractor = LinkExtractor()

        try:
            extractor.feed(html)
        except Exception:
            return []

        return [
            urljoin(page_url, link)
            for link in extractor.links
        ]