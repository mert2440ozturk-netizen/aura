import unittest

from app.services.analyzers.seo import (
    SeoAnalyzer,
)


class SeoAnalyzerTest(unittest.TestCase):
    def setUp(self) -> None:
        self.analyzer = SeoAnalyzer()

    def test_complete_page_has_no_seo_issues(
        self,
    ) -> None:
        html = """
        <!DOCTYPE html>
        <html lang="tr">
        <head>
            <title>AURA Kurumsal Analiz Sistemi</title>
            <meta
                name="description"
                content="AURA, kurumsal web sitelerini analiz eden güvenli ve kapsamlı bir sistemdir."
            >
            <meta
                property="og:title"
                content="AURA Kurumsal Analiz Sistemi"
            >
            <meta
                property="og:description"
                content="Kurumsal web sitesi analiz sistemi."
            >
            <meta
                property="og:image"
                content="https://example.com/aura.jpg"
            >
            <link
                rel="canonical"
                href="https://example.com/"
            >
        </head>
        <body>
            <h1>AURA Analiz Sistemi</h1>
            <h2>SEO Analizi</h2>
            <img
                src="aura.jpg"
                alt="AURA analiz ekranı"
            >
        </body>
        </html>
        """

        result = self.analyzer.analyze(
            html,
            sitemap_exists=True,
        )

        self.assertEqual(result["score"], 100)
        self.assertEqual(result["issues"], [])
        self.assertEqual(result["h1_count"], 1)
        self.assertEqual(result["h2_count"], 1)
        self.assertEqual(
            result["images_without_alt"],
            0,
        )

    def test_incomplete_page_reports_seo_issues(
        self,
    ) -> None:
        html = """
        <!DOCTYPE html>
        <html>
        <head></head>
        <body>
            <img src="first.jpg">
            <img src="second.jpg" alt="">
        </body>
        </html>
        """

        result = self.analyzer.analyze(
            html,
            sitemap_exists=False,
        )

        issue_codes = {
            issue["code"]
            for issue in result["issues"]
        }

        self.assertIn(
            "missing_title",
            issue_codes,
        )
        self.assertIn(
            "missing_meta_description",
            issue_codes,
        )
        self.assertIn(
            "missing_h1",
            issue_codes,
        )
        self.assertIn(
            "missing_h2",
            issue_codes,
        )
        self.assertIn(
            "missing_canonical",
            issue_codes,
        )
        self.assertIn(
            "images_without_alt",
            issue_codes,
        )
        self.assertIn(
            "missing_open_graph_tags",
            issue_codes,
        )
        self.assertIn(
            "missing_sitemap",
            issue_codes,
        )

        self.assertEqual(
            result["images_without_alt"],
            2,
        )
        self.assertEqual(result["score"], 0)


if __name__ == "__main__":
    unittest.main(verbosity=2)