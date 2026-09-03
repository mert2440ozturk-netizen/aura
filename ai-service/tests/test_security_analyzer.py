import unittest

from app.services.analyzers.security import (
    SecurityAnalyzer,
)


class SecurityAnalyzerTest(unittest.TestCase):
    def setUp(self) -> None:
        self.analyzer = SecurityAnalyzer()

    def test_secure_page_has_no_issues(
        self,
    ) -> None:
        result = self.analyzer.analyze(
            url="https://example.com/",
            ssl_valid=True,
            headers={
                "Strict-Transport-Security": (
                    "max-age=31536000"
                ),
                "Content-Security-Policy": (
                    "default-src 'self'"
                ),
                "X-Frame-Options": "DENY",
            },
            cookies=[
                {
                    "name": "session",
                    "secure": True,
                    "http_only": True,
                    "same_site": "lax",
                }
            ],
        )

        self.assertEqual(result["score"], 100)
        self.assertTrue(result["uses_https"])
        self.assertTrue(result["ssl_valid"])
        self.assertEqual(result["issues"], [])

        self.assertEqual(
            result["security_headers"],
            {
                "hsts": True,
                "csp": True,
                "x_frame_options": True,
            },
        )

    def test_insecure_page_reports_issues(
        self,
    ) -> None:
        result = self.analyzer.analyze(
            url="http://example.com/",
            ssl_valid=None,
            headers={},
            cookies=[
                {
                    "name": "session",
                    "secure": False,
                    "http_only": False,
                    "same_site": None,
                }
            ],
        )

        issue_codes = {
            issue["code"]
            for issue in result["issues"]
        }

        self.assertIn(
            "https_not_used",
            issue_codes,
        )
        self.assertIn(
            "missing_hsts",
            issue_codes,
        )
        self.assertIn(
            "missing_csp",
            issue_codes,
        )
        self.assertIn(
            "missing_x_frame_options",
            issue_codes,
        )
        self.assertIn(
            "cookie_without_secure",
            issue_codes,
        )
        self.assertIn(
            "cookie_without_http_only",
            issue_codes,
        )
        self.assertIn(
            "cookie_without_same_site",
            issue_codes,
        )

        csp_issue = next(
            issue
            for issue in result["issues"]
            if issue["code"] == "missing_csp"
        )

        self.assertEqual(
            csp_issue["severity"],
            "high",
        )
        self.assertLess(result["score"], 100)

    def test_invalid_ssl_is_high_severity(
        self,
    ) -> None:
        result = self.analyzer.analyze(
            url="https://example.com/",
            ssl_valid=False,
            headers={
                "Strict-Transport-Security": (
                    "max-age=31536000"
                ),
                "Content-Security-Policy": (
                    "default-src 'self'"
                ),
                "X-Frame-Options": "DENY",
            },
            cookies=[],
        )

        ssl_issue = next(
            issue
            for issue in result["issues"]
            if issue["code"] == "invalid_ssl"
        )

        self.assertEqual(
            ssl_issue["severity"],
            "high",
        )


if __name__ == "__main__":
    unittest.main(verbosity=2)