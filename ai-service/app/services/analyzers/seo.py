from dataclasses import asdict, dataclass
from html.parser import HTMLParser
from typing import Literal


class SeoHtmlParser(HTMLParser):
    def __init__(self) -> None:
        super().__init__()

        self._inside_title = False
        self._title_parts: list[str] = []

        self.meta_description: str | None = None
        self.h1_count = 0
        self.h2_count = 0
        self.canonical_url: str | None = None

        self.image_count = 0
        self.images_without_alt = 0

        self.open_graph_tags: set[str] = set()

    def handle_starttag(
        self,
        tag: str,
        attrs: list[tuple[str, str | None]],
    ) -> None:
        tag_name = tag.lower()

        attributes = {
            name.lower(): (value or "").strip()
            for name, value in attrs
        }

        if tag_name == "title":
            self._inside_title = True

        elif tag_name == "meta":
            meta_name = attributes.get("name", "").lower()
            meta_property = attributes.get(
                "property",
                "",
            ).lower()
            content = attributes.get("content", "")

            if (
                meta_name == "description"
                and content
            ):
                self.meta_description = content

            if (
                meta_property.startswith("og:")
                and content
            ):
                self.open_graph_tags.add(
                    meta_property
                )

        elif tag_name == "h1":
            self.h1_count += 1

        elif tag_name == "h2":
            self.h2_count += 1

        elif tag_name == "link":
            rel_values = {
                value.lower()
                for value in attributes
                .get("rel", "")
                .split()
            }

            if "canonical" in rel_values:
                self.canonical_url = (
                    attributes.get("href") or None
                )

        elif tag_name == "img":
            self.image_count += 1

            alt_text = attributes.get("alt")

            if alt_text is None or not alt_text.strip():
                self.images_without_alt += 1

    def handle_endtag(self, tag: str) -> None:
        if tag.lower() == "title":
            self._inside_title = False

    def handle_data(self, data: str) -> None:
        if self._inside_title:
            cleaned_data = data.strip()

            if cleaned_data:
                self._title_parts.append(
                    cleaned_data
                )

    @property
    def title(self) -> str | None:
        title_text = " ".join(
            self._title_parts
        ).strip()

        return title_text or None


SeoSeverity = Literal[
    "low",
    "medium",
    "high",
]


@dataclass(frozen=True)
class SeoIssue:
    code: str
    severity: SeoSeverity
    message: str


class SeoAnalyzer:
    REQUIRED_OPEN_GRAPH_TAGS = {
        "og:title",
        "og:description",
        "og:image",
    }

    SEVERITY_DEDUCTIONS = {
        "low": 5,
        "medium": 10,
        "high": 20,
    }

    def analyze(
        self,
        html: str,
        *,
        sitemap_exists: bool | None = None,
    ) -> dict:
        parser = SeoHtmlParser()
        parser.feed(html)
        parser.close()

        issues: list[SeoIssue] = []

        self._check_title(parser, issues)
        self._check_meta_description(
            parser,
            issues,
        )
        self._check_heading_structure(
            parser,
            issues,
        )
        self._check_canonical(parser, issues)
        self._check_images(parser, issues)
        self._check_open_graph(parser, issues)
        self._check_sitemap(
            sitemap_exists,
            issues,
        )

        deduction = sum(
            self.SEVERITY_DEDUCTIONS[
                issue.severity
            ]
            for issue in issues
        )

        score = max(0, 100 - deduction)

        return {
            "score": score,
            "title": parser.title,
            "meta_description": (
                parser.meta_description
            ),
            "h1_count": parser.h1_count,
            "h2_count": parser.h2_count,
            "canonical_url": parser.canonical_url,
            "image_count": parser.image_count,
            "images_without_alt": (
                parser.images_without_alt
            ),
            "open_graph_tags": sorted(
                parser.open_graph_tags
            ),
            "sitemap_exists": sitemap_exists,
            "issues": [
                asdict(issue)
                for issue in issues
            ],
        }

    @staticmethod
    def _check_title(
        parser: SeoHtmlParser,
        issues: list[SeoIssue],
    ) -> None:
        if parser.title is None:
            issues.append(
                SeoIssue(
                    code="missing_title",
                    severity="high",
                    message=(
                        "The page does not have a "
                        "title element."
                    ),
                )
            )
            return

        title_length = len(parser.title)

        if title_length < 10:
            issues.append(
                SeoIssue(
                    code="short_title",
                    severity="low",
                    message=(
                        "The page title is shorter "
                        "than 10 characters."
                    ),
                )
            )
        elif title_length > 60:
            issues.append(
                SeoIssue(
                    code="long_title",
                    severity="medium",
                    message=(
                        "The page title is longer "
                        "than 60 characters."
                    ),
                )
            )

    @staticmethod
    def _check_meta_description(
        parser: SeoHtmlParser,
        issues: list[SeoIssue],
    ) -> None:
        description = parser.meta_description

        if description is None:
            issues.append(
                SeoIssue(
                    code="missing_meta_description",
                    severity="high",
                    message=(
                        "The page does not have a "
                        "meta description."
                    ),
                )
            )
            return

        description_length = len(description)

        if description_length < 50:
            issues.append(
                SeoIssue(
                    code="short_meta_description",
                    severity="low",
                    message=(
                        "The meta description is "
                        "shorter than 50 characters."
                    ),
                )
            )
        elif description_length > 160:
            issues.append(
                SeoIssue(
                    code="long_meta_description",
                    severity="medium",
                    message=(
                        "The meta description is "
                        "longer than 160 characters."
                    ),
                )
            )

    @staticmethod
    def _check_heading_structure(
        parser: SeoHtmlParser,
        issues: list[SeoIssue],
    ) -> None:
        if parser.h1_count == 0:
            issues.append(
                SeoIssue(
                    code="missing_h1",
                    severity="high",
                    message=(
                        "The page does not contain "
                        "an H1 heading."
                    ),
                )
            )
        elif parser.h1_count > 1:
            issues.append(
                SeoIssue(
                    code="multiple_h1",
                    severity="medium",
                    message=(
                        "The page contains more "
                        "than one H1 heading."
                    ),
                )
            )

        if parser.h2_count == 0:
            issues.append(
                SeoIssue(
                    code="missing_h2",
                    severity="low",
                    message=(
                        "The page does not contain "
                        "an H2 heading."
                    ),
                )
            )

    @staticmethod
    def _check_canonical(
        parser: SeoHtmlParser,
        issues: list[SeoIssue],
    ) -> None:
        if parser.canonical_url is None:
            issues.append(
                SeoIssue(
                    code="missing_canonical",
                    severity="medium",
                    message=(
                        "The page does not define "
                        "a canonical URL."
                    ),
                )
            )

    @staticmethod
    def _check_images(
        parser: SeoHtmlParser,
        issues: list[SeoIssue],
    ) -> None:
        if parser.images_without_alt == 0:
            return

        issues.append(
            SeoIssue(
                code="images_without_alt",
                severity="medium",
                message=(
                    f"{parser.images_without_alt} "
                    "image(s) do not have meaningful "
                    "alt text."
                ),
            )
        )

    def _check_open_graph(
        self,
        parser: SeoHtmlParser,
        issues: list[SeoIssue],
    ) -> None:
        missing_tags = sorted(
            self.REQUIRED_OPEN_GRAPH_TAGS
            - parser.open_graph_tags
        )

        if not missing_tags:
            return

        issues.append(
            SeoIssue(
                code="missing_open_graph_tags",
                severity="low",
                message=(
                    "Missing Open Graph tags: "
                    + ", ".join(missing_tags)
                    + "."
                ),
            )
        )

    @staticmethod
    def _check_sitemap(
        sitemap_exists: bool | None,
        issues: list[SeoIssue],
    ) -> None:
        if sitemap_exists is False:
            issues.append(
                SeoIssue(
                    code="missing_sitemap",
                    severity="medium",
                    message=(
                        "A sitemap could not be "
                        "found for the website."
                    ),
                )
            )