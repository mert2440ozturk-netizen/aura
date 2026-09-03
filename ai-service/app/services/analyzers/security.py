from dataclasses import asdict, dataclass
from typing import Literal
from urllib.parse import urlsplit


SecuritySeverity = Literal[
    "low",
    "medium",
    "high",
]


@dataclass(frozen=True)
class SecurityIssue:
    code: str
    severity: SecuritySeverity
    message: str


class SecurityAnalyzer:
    SEVERITY_DEDUCTIONS = {
        "low": 5,
        "medium": 10,
        "high": 20,
    }

    def analyze(
        self,
        *,
        url: str,
        headers: dict[str, str],
        cookies: list[dict],
        ssl_valid: bool | None,
    ) -> dict:
        normalized_headers = {
            name.lower(): value.strip()
            for name, value in headers.items()
        }

        uses_https = (
            urlsplit(url).scheme.lower()
            == "https"
        )

        issues: list[SecurityIssue] = []

        self._check_https(
            uses_https,
            issues,
        )
        self._check_ssl(
            uses_https,
            ssl_valid,
            issues,
        )
        self._check_security_headers(
            normalized_headers,
            issues,
        )
        self._check_cookies(
            cookies,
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
            "uses_https": uses_https,
            "ssl_valid": ssl_valid,
            "security_headers": {
                "hsts": (
                    "strict-transport-security"
                    in normalized_headers
                ),
                "csp": (
                    "content-security-policy"
                    in normalized_headers
                ),
                "x_frame_options": (
                    "x-frame-options"
                    in normalized_headers
                ),
            },
            "cookie_count": len(cookies),
            "issues": [
                asdict(issue)
                for issue in issues
            ],
        }

    @staticmethod
    def _check_https(
        uses_https: bool,
        issues: list[SecurityIssue],
    ) -> None:
        if uses_https:
            return

        issues.append(
            SecurityIssue(
                code="https_not_used",
                severity="high",
                message=(
                    "The page is not served over "
                    "HTTPS."
                ),
            )
        )

    @staticmethod
    def _check_ssl(
        uses_https: bool,
        ssl_valid: bool | None,
        issues: list[SecurityIssue],
    ) -> None:
        if not uses_https:
            return

        if ssl_valid is False:
            issues.append(
                SecurityIssue(
                    code="invalid_ssl",
                    severity="high",
                    message=(
                        "The SSL certificate could "
                        "not be validated."
                    ),
                )
            )
        elif ssl_valid is None:
            issues.append(
                SecurityIssue(
                    code="ssl_not_checked",
                    severity="low",
                    message=(
                        "SSL certificate status was "
                        "not provided."
                    ),
                )
            )

    @staticmethod
    def _check_security_headers(
        headers: dict[str, str],
        issues: list[SecurityIssue],
    ) -> None:
        if (
            "strict-transport-security"
            not in headers
        ):
            issues.append(
                SecurityIssue(
                    code="missing_hsts",
                    severity="high",
                    message=(
                        "The Strict-Transport-Security "
                        "header is missing."
                    ),
                )
            )

        if "content-security-policy" not in headers:
            issues.append(
                SecurityIssue(
                    code="missing_csp",
                    severity="high",
                    message=(
                        "The Content-Security-Policy "
                        "header is missing."
                    ),
                )
            )

        if "x-frame-options" not in headers:
            issues.append(
                SecurityIssue(
                    code="missing_x_frame_options",
                    severity="medium",
                    message=(
                        "The X-Frame-Options header "
                        "is missing."
                    ),
                )
            )

    @staticmethod
    def _check_cookies(
        cookies: list[dict],
        issues: list[SecurityIssue],
    ) -> None:
        for cookie in cookies:
            cookie_name = str(
                cookie.get("name", "unnamed")
            )

            secure = bool(
                cookie.get("secure", False)
            )
            http_only = bool(
                cookie.get("http_only", False)
            )

            same_site_value = cookie.get(
                "same_site"
            )

            same_site = (
                str(same_site_value).lower()
                if same_site_value is not None
                else None
            )

            if not secure:
                issues.append(
                    SecurityIssue(
                        code="cookie_without_secure",
                        severity="medium",
                        message=(
                            f"Cookie '{cookie_name}' "
                            "does not use the Secure "
                            "attribute."
                        ),
                    )
                )

            if not http_only:
                issues.append(
                    SecurityIssue(
                        code="cookie_without_http_only",
                        severity="medium",
                        message=(
                            f"Cookie '{cookie_name}' "
                            "does not use the HttpOnly "
                            "attribute."
                        ),
                    )
                )

            if same_site is None:
                issues.append(
                    SecurityIssue(
                        code="cookie_without_same_site",
                        severity="low",
                        message=(
                            f"Cookie '{cookie_name}' "
                            "does not define a SameSite "
                            "attribute."
                        ),
                    )
                )
            elif (
                same_site == "none"
                and not secure
            ):
                issues.append(
                    SecurityIssue(
                        code=(
                            "insecure_same_site_none"
                        ),
                        severity="high",
                        message=(
                            f"Cookie '{cookie_name}' "
                            "uses SameSite=None without "
                            "the Secure attribute."
                        ),
                    )
                )