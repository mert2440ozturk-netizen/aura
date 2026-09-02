import unittest

from app.services.analyzers import (
    SeoAnalyzer,
    SeoPageDocument,
)


COMPLETE_HTML = """
<!doctype html>
<html lang="tr">
<head>
    <title>AURA Kurumsal Doküman Analizi</title>
    <meta name="description" content="AURA analiz sayfası">
    <meta property="og:title" content="AURA">
    <meta property="og:description" content="AURA analiz sayfası">
    <meta property="og:image" content="https://example.com/aura.png">
    <meta property="og:url" content="https://example.com/">
    <link rel="canonical" href="https://example.com/">
    <link rel="sitemap" href="https://example.com/sitemap.xml">
</head>
<body>
    <h1>AURA</h1>
    <h2>Özellikler</h2>
    <img src="aura.png" alt="AURA logosu">
</body>
</html>
"""


class SeoAnalyzerTest(unittest.TestCase):
    def setUp(self) -> None:
        self.analyzer = SeoAnalyzer()

    def test_complete_page_receives_full_score(self) -> None:
        report = self.analyzer.analyze(
            base_url="https://example.com/",
            pages=[
                SeoPageDocument(
                    url="https://example.com/",
                    html=COMPLETE_HTML,
                )
            ],
        )

        self.assertEqual(report.findings, [])
        self.assertEqual(report.summary.total_checks, 7)
        self.assertEqual(report.summary.passed_checks, 7)
        self.assertEqual(report.summary.score, 100)

    def test_missing_seo_fields_are_reported(self) -> None:
        report = self.analyzer.analyze(
            base_url="https://example.com/",
            pages=[
                SeoPageDocument(
                    url="https://example.com/",
                    html="<html><body></body></html>",
                )
            ],
        )

        finding_codes = {
            finding.code
            for finding in report.findings
        }

        self.assertEqual(
            finding_codes,
            {
                "seo.title.missing",
                "seo.meta_description.missing",
                "seo.headings.invalid",
                "seo.canonical.missing",
                "seo.open_graph.missing",
                "seo.sitemap.missing",
            },
        )
        self.assertEqual(report.summary.high, 2)
        self.assertEqual(report.summary.medium, 3)
        self.assertEqual(report.summary.low, 1)

    def test_missing_alt_attributes_include_counts(self) -> None:
        html = COMPLETE_HTML.replace(
            '<img src="aura.png" alt="AURA logosu">',
            (
                '<img src="first.png">'
                '<img src="second.png" alt="">'
            ),
        )

        report = self.analyzer.analyze(
            base_url="https://example.com/",
            pages=[
                SeoPageDocument(
                    url="https://example.com/",
                    html=html,
                )
            ],
        )

        finding = next(
            item
            for item in report.findings
            if item.code == "seo.images.alt_missing"
        )

        self.assertEqual(finding.details["image_count"], 2)
        self.assertEqual(finding.details["missing_alt_count"], 1)

    def test_h2_before_h1_is_reported(self) -> None:
        html = COMPLETE_HTML.replace(
            "<h1>AURA</h1>\n    <h2>Özellikler</h2>",
            "<h2>Özellikler</h2>\n    <h1>AURA</h1>",
        )

        report = self.analyzer.analyze(
            base_url="https://example.com/",
            pages=[
                SeoPageDocument(
                    url="https://example.com/",
                    html=html,
                )
            ],
        )

        self.assertIn(
            "seo.headings.invalid",
            {
                finding.code
                for finding in report.findings
            },
        )

    def test_discovered_sitemap_satisfies_site_check(self) -> None:
        html_without_sitemap = COMPLETE_HTML.replace(
            (
                '    <link rel="sitemap" '
                'href="https://example.com/sitemap.xml">\n'
            ),
            "",
        )

        report = self.analyzer.analyze(
            base_url="https://example.com/",
            pages=[
                SeoPageDocument(
                    url="https://example.com/",
                    html=html_without_sitemap,
                )
            ],
            sitemap_urls=["https://example.com/sitemap.xml"],
        )

        self.assertNotIn(
            "seo.sitemap.missing",
            {
                finding.code
                for finding in report.findings
            },
        )


if __name__ == "__main__":
    unittest.main(verbosity=2)
