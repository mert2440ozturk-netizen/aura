import unittest

from app.services.analyzers.accessibility import (
    AccessibilityAnalyzer,
)


class AccessibilityAnalyzerTest(
    unittest.TestCase
):
    def setUp(self) -> None:
        self.analyzer = AccessibilityAnalyzer()

    def test_accessible_page_has_no_issues(
        self,
    ) -> None:
        html = """
        <!DOCTYPE html>
        <html lang="tr">
        <body>
            <h1>AURA</h1>
            <h2>Accessibility</h2>
            <h3>Form</h3>

            <img
                src="decorative.jpg"
                alt=""
            >

            <label for="email">
                Email
            </label>
            <input id="email" type="email">

            <label>
                Name
                <input id="name" type="text">
            </label>

            <input
                type="search"
                aria-label="Search"
            >

            <input type="hidden">
        </body>
        </html>
        """

        result = self.analyzer.analyze(
            html=html,
            contrast_samples=[
                {
                    "name": "body_text",
                    "foreground": "#000000",
                    "background": "#FFFFFF",
                    "large_text": False,
                }
            ],
        )

        self.assertEqual(result["score"], 100)
        self.assertEqual(result["issues"], [])
        self.assertEqual(
            result["images_without_alt"],
            0,
        )
        self.assertEqual(
            result["unlabeled_form_controls"],
            0,
        )
        self.assertEqual(
            result["heading_levels"],
            [1, 2, 3],
        )
        self.assertEqual(
            result["contrast_results"][0]["ratio"],
            21.0,
        )

    def test_inaccessible_page_reports_issues(
        self,
    ) -> None:
        html = """
        <!DOCTYPE html>
        <html>
        <body>
            <h1>AURA</h1>
            <h3>Skipped heading</h3>

            <img src="content.jpg">
            <input type="text">
        </body>
        </html>
        """

        result = self.analyzer.analyze(
            html=html,
            contrast_samples=[
                {
                    "name": "low_contrast_text",
                    "foreground": "#777777",
                    "background": "#888888",
                    "large_text": False,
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
                "missing_html_lang",
                "images_without_alt",
                "unlabeled_form_controls",
                "skipped_heading_levels",
                "insufficient_contrast",
            },
        )

        self.assertEqual(
            result["skipped_heading_levels"],
            [
                {
                    "from_level": 1,
                    "to_level": 3,
                }
            ],
        )

        self.assertFalse(
            result["contrast_results"][0][
                "passes"
            ]
        )

        self.assertEqual(result["score"], 10)

    def test_label_after_control_is_recognized(
        self,
    ) -> None:
        html = """
        <!DOCTYPE html>
        <html lang="en">
        <body>
            <input id="username" type="text">
            <label for="username">
                Username
            </label>
        </body>
        </html>
        """

        result = self.analyzer.analyze(
            html=html,
            contrast_samples=[
                {
                    "name": "form_text",
                    "foreground": "#111111",
                    "background": "#FFFFFF",
                    "large_text": False,
                }
            ],
        )

        self.assertEqual(
            result["unlabeled_form_controls"],
            0,
        )
        self.assertEqual(result["issues"], [])


if __name__ == "__main__":
    unittest.main(verbosity=2)