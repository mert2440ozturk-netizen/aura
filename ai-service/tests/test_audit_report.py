import json
import unittest

from app.services.audit import (
    AuditReportError,
    AuditReportService,
)


class FakeLLMService:
    def __init__(self, response: str) -> None:
        self.response = response
        self.last_question: str | None = None
        self.last_context: str | None = None

    def answer_question(
        self,
        question: str,
        context: str,
    ) -> str:
        self.last_question = question
        self.last_context = context

        return self.response


class AuditReportServiceTest(
    unittest.TestCase
):
    def setUp(self) -> None:
        self.technical_data = {
            "scoring": {
                "overall_score": 75,
            },
            "categories": {
                "seo": {
                    "score": 90,
                    "issues": [],
                },
                "security": {
                    "score": 80,
                    "issues": [
                        {
                            "code": "missing_csp",
                            "severity": "high",
                            "message": (
                                "CSP header is missing."
                            ),
                        }
                    ],
                },
                "performance": {
                    "score": 60,
                    "issues": [
                        {
                            "code": "large_images",
                            "severity": "medium",
                            "message": (
                                "Large images were found."
                            ),
                        }
                    ],
                },
                "accessibility": {
                    "score": 70,
                    "issues": [],
                },
            },
        }

    def test_generates_grounded_report(
        self,
    ) -> None:
        llm_response = json.dumps(
            {
                "general_assessment": (
                    "Güvenlik ve performans "
                    "iyileştirilmelidir."
                ),
                "priority_recommendations": [
                    {
                        "issue_code": "missing_csp",
                        "recommendation": (
                            "CSP başlığı eklenmelidir."
                        ),
                    },
                    {
                        "issue_code": "large_images",
                        "recommendation": (
                            "Büyük görseller "
                            "optimize edilmelidir."
                        ),
                    },
                ],
            },
            ensure_ascii=False,
        )

        fake_llm = FakeLLMService(
            llm_response
        )

        service = AuditReportService(
            fake_llm
        )

        result = service.generate_report(
            self.technical_data
        )

        self.assertEqual(
            len(
                result[
                    "priority_recommendations"
                ]
            ),
            2,
        )

        self.assertEqual(
            result[
                "priority_recommendations"
            ][0]["issue_code"],
            "missing_csp",
        )

        self.assertIsNotNone(
            fake_llm.last_context
        )

        self.assertIn(
            "missing_csp",
            fake_llm.last_context or "",
        )

    def test_rejects_invented_issue(
        self,
    ) -> None:
        llm_response = json.dumps(
            {
                "general_assessment": (
                    "Bir güvenlik sorunu bulundu."
                ),
                "priority_recommendations": [
                    {
                        "issue_code": (
                            "invented_vulnerability"
                        ),
                        "recommendation": (
                            "Uydurulan sorun "
                            "giderilmelidir."
                        ),
                    }
                ],
            },
            ensure_ascii=False,
        )

        service = AuditReportService(
            FakeLLMService(llm_response)
        )

        with self.assertRaises(
            AuditReportError
        ):
            service.generate_report(
                self.technical_data
            )

    def test_rejects_invalid_json(
        self,
    ) -> None:
        service = AuditReportService(
            FakeLLMService(
                "This is not JSON."
            )
        )

        with self.assertRaises(
            AuditReportError
        ):
            service.generate_report(
                self.technical_data
            )

    def test_accepts_markdown_json_fence(
        self,
    ) -> None:
        llm_response = """
        ```json
        {
          "general_assessment": "Rapor hazırlandı.",
          "priority_recommendations": []
        }
        ```
        """

        service = AuditReportService(
            FakeLLMService(llm_response)
        )

        result = service.generate_report(
            {
                "scoring": {
                    "overall_score": 100,
                },
                "categories": {
                    category: {
                        "score": 100,
                        "issues": [],
                    }
                    for category in (
                        "seo",
                        "security",
                        "performance",
                        "accessibility",
                    )
                },
            }
        )

        self.assertEqual(
            result[
                "priority_recommendations"
            ],
            [],
        )


if __name__ == "__main__":
    unittest.main(verbosity=2)