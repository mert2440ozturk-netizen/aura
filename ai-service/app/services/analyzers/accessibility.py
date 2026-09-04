from dataclasses import asdict, dataclass
from html.parser import HTMLParser
from typing import Literal


FORM_CONTROL_TAGS = {
    "input",
    "select",
    "textarea",
}


class AccessibilityHtmlParser(HTMLParser):
    def __init__(self) -> None:
        super().__init__()

        self.html_lang: str | None = None

        self.image_count = 0
        self.images_without_alt = 0

        self.form_control_count = 0

        self._form_controls: list[
            dict[str, str | bool | None]
        ] = []

        self._label_for_values: set[str] = set()
        self._label_depth = 0

        self.heading_levels: list[int] = []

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

        if tag_name == "html":
            self.html_lang = (
                attributes.get("lang") or None
            )

        elif tag_name == "label":
            self._label_depth += 1

            label_for = attributes.get("for")

            if label_for:
                self._label_for_values.add(
                    label_for
                )

        elif tag_name == "img":
            self.image_count += 1

            if "alt" not in attributes:
                self.images_without_alt += 1

        elif tag_name in FORM_CONTROL_TAGS:
            if (
                tag_name == "input"
                and attributes
                .get("type", "")
                .lower()
                == "hidden"
            ):
                return

            self.form_control_count += 1

            has_accessible_name = any(
                (
                    attributes.get("aria-label"),
                    attributes.get(
                        "aria-labelledby"
                    ),
                )
            )

            self._form_controls.append(
                {
                    "id": (
                        attributes.get("id")
                        or None
                    ),
                    "has_accessible_name": (
                        has_accessible_name
                    ),
                    "inside_label": (
                        self._label_depth > 0
                    ),
                }
            )

        elif (
            len(tag_name) == 2
            and tag_name.startswith("h")
            and tag_name[1].isdigit()
        ):
            heading_level = int(tag_name[1])

            if 1 <= heading_level <= 6:
                self.heading_levels.append(
                    heading_level
                )

    def handle_endtag(self, tag: str) -> None:
        if (
            tag.lower() == "label"
            and self._label_depth > 0
        ):
            self._label_depth -= 1

    @property
    def unlabeled_form_controls(self) -> int:
        unlabeled_count = 0

        for control in self._form_controls:
            if control["has_accessible_name"]:
                continue

            if control["inside_label"]:
                continue

            control_id = control["id"]

            if (
                isinstance(control_id, str)
                and control_id
                in self._label_for_values
            ):
                continue

            unlabeled_count += 1

        return unlabeled_count

    @property
    def skipped_heading_levels(
        self,
    ) -> list[tuple[int, int]]:
        skipped_levels: list[
            tuple[int, int]
        ] = []

        for previous, current in zip(
            self.heading_levels,
            self.heading_levels[1:],
        ):
            if current > previous + 1:
                skipped_levels.append(
                    (previous, current)
                )

        return skipped_levels

AccessibilitySeverity = Literal[
    "low",
    "medium",
    "high",
]


@dataclass(frozen=True)
class AccessibilityIssue:
    code: str
    severity: AccessibilitySeverity
    message: str


def calculate_contrast_ratio(
    foreground: str,
    background: str,
) -> float:
    foreground_rgb = _hex_to_rgb(foreground)
    background_rgb = _hex_to_rgb(background)

    foreground_luminance = _relative_luminance(
        foreground_rgb
    )
    background_luminance = _relative_luminance(
        background_rgb
    )

    lighter = max(
        foreground_luminance,
        background_luminance,
    )
    darker = min(
        foreground_luminance,
        background_luminance,
    )

    return round(
        (lighter + 0.05) / (darker + 0.05),
        2,
    )


def _hex_to_rgb(
    color: str,
) -> tuple[int, int, int]:
    normalized_color = (
        color.strip().lstrip("#")
    )

    if len(normalized_color) == 3:
        normalized_color = "".join(
            character * 2
            for character in normalized_color
        )

    if len(normalized_color) != 6:
        raise ValueError(
            "Color must use the #RGB or #RRGGBB format."
        )

    try:
        return (
            int(normalized_color[0:2], 16),
            int(normalized_color[2:4], 16),
            int(normalized_color[4:6], 16),
        )
    except ValueError as exception:
        raise ValueError(
            "Color contains invalid hexadecimal values."
        ) from exception


def _relative_luminance(
    rgb: tuple[int, int, int],
) -> float:
    channels = [
        channel / 255
        for channel in rgb
    ]

    linear_channels = [
        (
            channel / 12.92
            if channel <= 0.04045
            else (
                (channel + 0.055) / 1.055
            ) ** 2.4
        )
        for channel in channels
    ]

    red, green, blue = linear_channels

    return (
        0.2126 * red
        + 0.7152 * green
        + 0.0722 * blue
    )


class AccessibilityAnalyzer:
    SEVERITY_DEDUCTIONS = {
        "low": 5,
        "medium": 10,
        "high": 20,
    }

    def analyze(
        self,
        *,
        html: str,
        contrast_samples: list[dict],
    ) -> dict:
        parser = AccessibilityHtmlParser()
        parser.feed(html)
        parser.close()

        contrast_results = (
            self._build_contrast_results(
                contrast_samples
            )
        )

        issues: list[
            AccessibilityIssue
        ] = []

        self._check_language(parser, issues)
        self._check_images(parser, issues)
        self._check_form_labels(
            parser,
            issues,
        )
        self._check_heading_hierarchy(
            parser,
            issues,
        )
        self._check_contrast(
            contrast_results,
            issues,
        )

        deduction = sum(
            self.SEVERITY_DEDUCTIONS[
                issue.severity
            ]
            for issue in issues
        )

        skipped_heading_levels = [
            {
                "from_level": previous,
                "to_level": current,
            }
            for previous, current
            in parser.skipped_heading_levels
        ]

        return {
            "score": max(0, 100 - deduction),
            "language": parser.html_lang,
            "image_count": parser.image_count,
            "images_without_alt": (
                parser.images_without_alt
            ),
            "form_control_count": (
                parser.form_control_count
            ),
            "unlabeled_form_controls": (
                parser.unlabeled_form_controls
            ),
            "heading_levels": (
                parser.heading_levels
            ),
            "skipped_heading_levels": (
                skipped_heading_levels
            ),
            "contrast_results": (
                contrast_results
            ),
            "issues": [
                asdict(issue)
                for issue in issues
            ],
        }

    @staticmethod
    def _build_contrast_results(
        contrast_samples: list[dict],
    ) -> list[dict]:
        results: list[dict] = []

        for sample in contrast_samples:
            ratio = calculate_contrast_ratio(
                str(sample["foreground"]),
                str(sample["background"]),
            )

            is_large_text = bool(
                sample.get("large_text", False)
            )

            required_ratio = (
                3.0
                if is_large_text
                else 4.5
            )

            results.append(
                {
                    "name": str(sample["name"]),
                    "foreground": str(
                        sample["foreground"]
                    ),
                    "background": str(
                        sample["background"]
                    ),
                    "large_text": is_large_text,
                    "ratio": ratio,
                    "required_ratio": (
                        required_ratio
                    ),
                    "passes": (
                        ratio >= required_ratio
                    ),
                }
            )

        return results

    @staticmethod
    def _check_language(
        parser: AccessibilityHtmlParser,
        issues: list[AccessibilityIssue],
    ) -> None:
        if parser.html_lang is not None:
            return

        issues.append(
            AccessibilityIssue(
                code="missing_html_lang",
                severity="high",
                message=(
                    "The HTML element does not "
                    "define a language."
                ),
            )
        )

    @staticmethod
    def _check_images(
        parser: AccessibilityHtmlParser,
        issues: list[AccessibilityIssue],
    ) -> None:
        if parser.images_without_alt == 0:
            return

        issues.append(
            AccessibilityIssue(
                code="images_without_alt",
                severity="high",
                message=(
                    f"{parser.images_without_alt} "
                    "image(s) do not define an alt "
                    "attribute."
                ),
            )
        )

    @staticmethod
    def _check_form_labels(
        parser: AccessibilityHtmlParser,
        issues: list[AccessibilityIssue],
    ) -> None:
        unlabeled_count = (
            parser.unlabeled_form_controls
        )

        if unlabeled_count == 0:
            return

        issues.append(
            AccessibilityIssue(
                code="unlabeled_form_controls",
                severity="high",
                message=(
                    f"{unlabeled_count} form "
                    "control(s) do not have an "
                    "accessible label."
                ),
            )
        )

    @staticmethod
    def _check_heading_hierarchy(
        parser: AccessibilityHtmlParser,
        issues: list[AccessibilityIssue],
    ) -> None:
        if (
            parser.heading_levels
            and 1 not in parser.heading_levels
        ):
            issues.append(
                AccessibilityIssue(
                    code="missing_h1",
                    severity="medium",
                    message=(
                        "The page does not contain "
                        "an H1 heading."
                    ),
                )
            )

        skipped_levels = (
            parser.skipped_heading_levels
        )

        if skipped_levels:
            issues.append(
                AccessibilityIssue(
                    code="skipped_heading_levels",
                    severity="medium",
                    message=(
                        f"{len(skipped_levels)} "
                        "heading level transition(s) "
                        "skip a level."
                    ),
                )
            )

    @staticmethod
    def _check_contrast(
        contrast_results: list[dict],
        issues: list[AccessibilityIssue],
    ) -> None:
        if not contrast_results:
            issues.append(
                AccessibilityIssue(
                    code="contrast_not_checked",
                    severity="low",
                    message=(
                        "No color contrast samples "
                        "were provided."
                    ),
                )
            )
            return

        failed_results = [
            result
            for result in contrast_results
            if not result["passes"]
        ]

        if not failed_results:
            return

        issues.append(
            AccessibilityIssue(
                code="insufficient_contrast",
                severity="high",
                message=(
                    f"{len(failed_results)} color "
                    "contrast sample(s) do not meet "
                    "the required ratio."
                ),
            )
        )