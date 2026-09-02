from dataclasses import dataclass
from html.parser import HTMLParser

from app.services.analyzers.common import (
    AnalyzerFinding,
    AnalyzerSummary,
    build_summary,
)


REQUIRED_OPEN_GRAPH_PROPERTIES = {
    "og:description",
    "og:image",
    "og:title",
    "og:url",
}


@dataclass(frozen=True)
class SeoPageDocument:
    url: str
    html: str


@dataclass(frozen=True)
class SeoAnalysisReport:
    summary: AnalyzerSummary
    findings: list[AnalyzerFinding]


class SeoHtmlParser(HTMLParser):
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)

        self.title_parts: list[str] = []
        self.meta_values: dict[str, str] = {}
        self.headings: list[str] = []
        self.canonical_urls: list[str] = []
        self.sitemap_urls: list[str] = []
        self.image_count = 0
        self.images_missing_alt = 0

        self._title_depth = 0

    @property
    def title(self) -> str:
        return " ".join(self.title_parts).strip()

    def handle_starttag(
        self,
        tag: str,
        attrs: list[tuple[str, str | None]],
    ) -> None:
        normalized_tag = tag.lower()
        attributes = {
            name.lower(): (value or "").strip()
            for name, value in attrs
        }

        if normalized_tag == "title":
            self._title_depth += 1

        if normalized_tag in {"h1", "h2"}:
            self.headings.append(normalized_tag)

        if normalized_tag == "meta":
            key = (
                attributes.get("name")
                or attributes.get("property")
                or ""
            ).lower()

            if key:
                self.meta_values[key] = attributes.get(
                    "content",
                    "",
                )

        if normalized_tag == "link":
            relations = {
                relation.lower()
                for relation in attributes
                .get("rel", "")
                .split()
            }
            href = attributes.get("href", "")

            if href and "canonical" in relations:
                self.canonical_urls.append(href)

            if href and "sitemap" in relations:
                self.sitemap_urls.append(href)

        if normalized_tag == "img":
            self.image_count += 1

            if "alt" not in attributes:
                self.images_missing_alt += 1

    def handle_endtag(self, tag: str) -> None:
        if tag.lower() == "title" and self._title_depth > 0:
            self._title_depth -= 1

    def handle_data(self, data: str) -> None:
        if self._title_depth > 0 and data.strip():
            self.title_parts.append(data.strip())


class SeoAnalyzer:
    checks_per_page = 6
    site_checks = 1

    def analyze(
        self,
        *,
        base_url: str,
        pages: list[SeoPageDocument],
        sitemap_urls: list[str] | None = None,
    ) -> SeoAnalysisReport:
        findings: list[AnalyzerFinding] = []
        sitemap_found = bool(sitemap_urls)

        for page in pages:
            parser = SeoHtmlParser()

            try:
                parser.feed(page.html)
                parser.close()
            except Exception:
                findings.append(
                    AnalyzerFinding(
                        code="seo.html.parse_error",
                        title="HTML ayrıştırılamadı",
                        message=(
                            "Sayfanın HTML içeriği güvenilir biçimde "
                            "ayrıştırılamadı."
                        ),
                        severity="high",
                        page_url=page.url,
                    )
                )
                continue

            findings.extend(
                self._analyze_page(
                    page=page,
                    parser=parser,
                )
            )

            if parser.sitemap_urls:
                sitemap_found = True

        if not sitemap_found:
            findings.append(
                AnalyzerFinding(
                    code="seo.sitemap.missing",
                    title="Sitemap bulunamadı",
                    message=(
                        "Crawler veya HTML içeriği içerisinde bir "
                        "sitemap bildirimi bulunamadı."
                    ),
                    severity="medium",
                    page_url=base_url,
                )
            )

        total_checks = (
            len(pages) * self.checks_per_page
            + self.site_checks
        )

        return SeoAnalysisReport(
            summary=build_summary(
                total_checks=total_checks,
                findings=findings,
            ),
            findings=findings,
        )

    def _analyze_page(
        self,
        *,
        page: SeoPageDocument,
        parser: SeoHtmlParser,
    ) -> list[AnalyzerFinding]:
        findings: list[AnalyzerFinding] = []

        if not parser.title:
            findings.append(
                AnalyzerFinding(
                    code="seo.title.missing",
                    title="Sayfa başlığı eksik",
                    message="Sayfada dolu bir title etiketi bulunamadı.",
                    severity="high",
                    page_url=page.url,
                )
            )

        if not parser.meta_values.get("description"):
            findings.append(
                AnalyzerFinding(
                    code="seo.meta_description.missing",
                    title="Meta description eksik",
                    message=(
                        "Sayfada dolu bir meta description "
                        "bulunamadı."
                    ),
                    severity="medium",
                    page_url=page.url,
                )
            )

        h1_count = parser.headings.count("h1")
        heading_problem = (
            h1_count != 1
            or (
                "h2" in parser.headings
                and (
                    "h1" not in parser.headings
                    or parser.headings.index("h2")
                    < parser.headings.index("h1")
                )
            )
        )

        if heading_problem:
            findings.append(
                AnalyzerFinding(
                    code="seo.headings.invalid",
                    title="H1/H2 yapısı hatalı",
                    message=(
                        "Sayfada tam olarak bir H1 bulunmalı ve "
                        "H2 başlıkları H1'den sonra gelmelidir."
                    ),
                    severity="high" if h1_count == 0 else "medium",
                    page_url=page.url,
                    details={"h1_count": h1_count},
                )
            )

        if not parser.canonical_urls:
            findings.append(
                AnalyzerFinding(
                    code="seo.canonical.missing",
                    title="Canonical bağlantısı eksik",
                    message=(
                        "Sayfada rel=canonical bağlantısı "
                        "bulunamadı."
                    ),
                    severity="medium",
                    page_url=page.url,
                )
            )

        if parser.images_missing_alt > 0:
            findings.append(
                AnalyzerFinding(
                    code="seo.images.alt_missing",
                    title="Görsel alt metinleri eksik",
                    message=(
                        f"{parser.images_missing_alt} görselde alt "
                        "niteliği bulunamadı."
                    ),
                    severity="medium",
                    page_url=page.url,
                    details={
                        "image_count": parser.image_count,
                        "missing_alt_count": (
                            parser.images_missing_alt
                        ),
                    },
                )
            )

        missing_open_graph = sorted(
            property_name
            for property_name
            in REQUIRED_OPEN_GRAPH_PROPERTIES
            if not parser.meta_values.get(property_name)
        )

        if missing_open_graph:
            findings.append(
                AnalyzerFinding(
                    code="seo.open_graph.missing",
                    title="Open Graph alanları eksik",
                    message=(
                        "Gerekli Open Graph alanlarından bazıları "
                        "bulunamadı."
                    ),
                    severity="low",
                    page_url=page.url,
                    details={
                        "missing_properties": missing_open_graph,
                    },
                )
            )

        return findings
