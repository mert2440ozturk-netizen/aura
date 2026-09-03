import unittest

from app.services.analyzers.performance import (
    PerformanceAnalyzer,
)


class PerformanceAnalyzerTest(
    unittest.TestCase
):
    def setUp(self) -> None:
        self.analyzer = PerformanceAnalyzer()

    def test_fast_page_has_no_issues(
        self,
    ) -> None:
        result = self.analyzer.analyze(
            page_size_bytes=1_000_000,
            request_count=30,
            response_time_ms=500,
            images=[
                {
                    "url": (
                        "https://example.com/"
                        "image.jpg"
                    ),
                    "size_bytes": 400_000,
                }
            ],
        )

        self.assertEqual(result["score"], 100)
        self.assertEqual(result["issues"], [])
        self.assertEqual(
            result["large_image_count"],
            0,
        )

    def test_medium_limits_report_issues(
        self,
    ) -> None:
        result = self.analyzer.analyze(
            page_size_bytes=2_000_000,
            request_count=60,
            response_time_ms=1_500,
            images=[
                {
                    "url": (
                        "https://example.com/"
                        "large.jpg"
                    ),
                    "size_bytes": 600_000,
                }
            ],
        )

        issue_codes = {
            issue["code"]
            for issue in result["issues"]
        }

        self.assertEqual(
            issue_codes,
            {
                "large_page",
                "high_request_count",
                "slow_response",
                "large_images",
            },
        )

        self.assertEqual(result["score"], 60)
        self.assertEqual(
            result["large_image_count"],
            1,
        )

    def test_high_limits_report_high_severity(
        self,
    ) -> None:
        result = self.analyzer.analyze(
            page_size_bytes=4_000_000,
            request_count=120,
            response_time_ms=3_500,
            images=[
                {
                    "url": (
                        "https://example.com/"
                        "very-large.jpg"
                    ),
                    "size_bytes": 1_200_000,
                }
            ],
        )

        self.assertEqual(result["score"], 20)

        self.assertTrue(
            all(
                issue["severity"] == "high"
                for issue in result["issues"]
            )
        )

        self.assertEqual(
            result["large_images"],
            [
                {
                    "url": (
                        "https://example.com/"
                        "very-large.jpg"
                    ),
                    "size_bytes": 1_200_000,
                }
            ],
        )


if __name__ == "__main__":
    unittest.main(verbosity=2)