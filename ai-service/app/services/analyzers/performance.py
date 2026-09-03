from dataclasses import asdict, dataclass
from typing import Literal


PerformanceSeverity = Literal[
    "low",
    "medium",
    "high",
]


@dataclass(frozen=True)
class PerformanceIssue:
    code: str
    severity: PerformanceSeverity
    message: str


class PerformanceAnalyzer:
    MEDIUM_PAGE_SIZE_BYTES = 1_500_000
    HIGH_PAGE_SIZE_BYTES = 3_000_000

    MEDIUM_REQUEST_COUNT = 50
    HIGH_REQUEST_COUNT = 100

    MEDIUM_RESPONSE_TIME_MS = 1_000
    HIGH_RESPONSE_TIME_MS = 3_000

    LARGE_IMAGE_SIZE_BYTES = 500_000
    VERY_LARGE_IMAGE_SIZE_BYTES = 1_000_000

    SEVERITY_DEDUCTIONS = {
        "low": 5,
        "medium": 10,
        "high": 20,
    }

    def analyze(
        self,
        *,
        page_size_bytes: int,
        request_count: int,
        response_time_ms: float,
        images: list[dict],
    ) -> dict:
        issues: list[PerformanceIssue] = []

        large_images = [
            {
                "url": str(image["url"]),
                "size_bytes": int(
                    image["size_bytes"]
                ),
            }
            for image in images
            if int(image["size_bytes"])
            >= self.LARGE_IMAGE_SIZE_BYTES
        ]

        self._check_page_size(
            page_size_bytes,
            issues,
        )
        self._check_request_count(
            request_count,
            issues,
        )
        self._check_response_time(
            response_time_ms,
            issues,
        )
        self._check_large_images(
            large_images,
            issues,
        )

        deduction = sum(
            self.SEVERITY_DEDUCTIONS[
                issue.severity
            ]
            for issue in issues
        )

        return {
            "score": max(0, 100 - deduction),
            "page_size_bytes": page_size_bytes,
            "request_count": request_count,
            "response_time_ms": (
                response_time_ms
            ),
            "image_count": len(images),
            "large_image_count": len(
                large_images
            ),
            "large_images": large_images,
            "issues": [
                asdict(issue)
                for issue in issues
            ],
        }

    def _check_page_size(
        self,
        page_size_bytes: int,
        issues: list[PerformanceIssue],
    ) -> None:
        if (
            page_size_bytes
            > self.HIGH_PAGE_SIZE_BYTES
        ):
            issues.append(
                PerformanceIssue(
                    code="very_large_page",
                    severity="high",
                    message=(
                        "The page size is greater "
                        "than 3 MB."
                    ),
                )
            )
        elif (
            page_size_bytes
            > self.MEDIUM_PAGE_SIZE_BYTES
        ):
            issues.append(
                PerformanceIssue(
                    code="large_page",
                    severity="medium",
                    message=(
                        "The page size is greater "
                        "than 1.5 MB."
                    ),
                )
            )

    def _check_request_count(
        self,
        request_count: int,
        issues: list[PerformanceIssue],
    ) -> None:
        if (
            request_count
            > self.HIGH_REQUEST_COUNT
        ):
            issues.append(
                PerformanceIssue(
                    code="very_high_request_count",
                    severity="high",
                    message=(
                        "The page makes more than "
                        "100 requests."
                    ),
                )
            )
        elif (
            request_count
            > self.MEDIUM_REQUEST_COUNT
        ):
            issues.append(
                PerformanceIssue(
                    code="high_request_count",
                    severity="medium",
                    message=(
                        "The page makes more than "
                        "50 requests."
                    ),
                )
            )

    def _check_response_time(
        self,
        response_time_ms: float,
        issues: list[PerformanceIssue],
    ) -> None:
        if (
            response_time_ms
            > self.HIGH_RESPONSE_TIME_MS
        ):
            issues.append(
                PerformanceIssue(
                    code="very_slow_response",
                    severity="high",
                    message=(
                        "The response time is greater "
                        "than 3000 milliseconds."
                    ),
                )
            )
        elif (
            response_time_ms
            > self.MEDIUM_RESPONSE_TIME_MS
        ):
            issues.append(
                PerformanceIssue(
                    code="slow_response",
                    severity="medium",
                    message=(
                        "The response time is greater "
                        "than 1000 milliseconds."
                    ),
                )
            )

    def _check_large_images(
        self,
        large_images: list[dict],
        issues: list[PerformanceIssue],
    ) -> None:
        if not large_images:
            return

        has_very_large_image = any(
            image["size_bytes"]
            >= self.VERY_LARGE_IMAGE_SIZE_BYTES
            for image in large_images
        )

        issues.append(
            PerformanceIssue(
                code="large_images",
                severity=(
                    "high"
                    if has_very_large_image
                    else "medium"
                ),
                message=(
                    f"{len(large_images)} image(s) "
                    "are greater than or equal to "
                    "500 KB."
                ),
            )
        )