import json
import unittest

from fastapi.testclient import TestClient

from app.core.config import INTERNAL_API_KEY
from app.main import app
from app.services.llm import get_llm_service


class FakeAuditLLMService:
    def __init__(
        self,
        *,
        invented_issue: bool = False,
    ) -> None:
        self.invented_issue = invented_issue

    def answer_question(
        self,
        question: str,
        context: str,
    ) -> str:
        issue_code = (
            "invented_vulnerability"
            if self.invented_issue
            else "missing_csp"
        )

        return json.dumps(
            {
                "general_assessment": (
                    "Denetim sonucunda güvenlik "
                    "iyileştirmesi gerekmektedir."
                ),
                "priority_recommendations": [
                    {
                        "issue_code": issue_code,
                        "recommendation": (
                            "Content-Security-Policy "
                            "başlığı eklenmelidir."
                        ),
                    }
                ],
            },
            ensure_ascii=False,
        )


class AuditApiTest(unittest.TestCase):
    def setUp(self) -> None:
        self.client = TestClient(app)

        self.headers = {
            "X-Internal-API-Key": (
                INTERNAL_API_KEY
            )
        }

        self.payload = {
            "website_id": 1,
            "scan_id": 1,
            "seo": {
                "score": 80,
                "issues": [],
                "metrics": {},
            },
            "security": {
                "score": 70,
                "issues": [
                    {
                        "code": "missing_csp",
                        "severity": "high",
                        "message": (
                            "CSP header is missing."
                        ),
                    }
                ],
                "metrics": {},
            },
            "performance": {
                "score": 60,
                "issues": [],
                "metrics": {},
            },
            "accessibility": {
                "score": 90,
                "issues": [],
                "metrics": {},
            },
        }

    def tearDown(self) -> None:
        app.dependency_overrides.clear()
        self.client.close()

    def test_missing_api_key_returns_401(
        self,
    ) -> None:
        response = self.client.post(
            "/internal/ai/analyze-audit",
            json=self.payload,
        )

        self.assertEqual(
            response.status_code,
            401,
        )

    def test_returns_scores_and_grounded_report(
        self,
    ) -> None:
        app.dependency_overrides[
            get_llm_service
        ] = lambda: FakeAuditLLMService()

        first_response = self.client.post(
            "/internal/ai/analyze-audit",
            headers=self.headers,
            json=self.payload,
        )

        second_response = self.client.post(
            "/internal/ai/analyze-audit",
            headers=self.headers,
            json=self.payload,
        )

        self.assertEqual(
            first_response.status_code,
            200,
        )
        self.assertEqual(
            second_response.status_code,
            200,
        )

        first_result = first_response.json()
        second_result = second_response.json()

        self.assertEqual(
            first_result["overall_score"],
            74.0,
        )
        self.assertEqual(
            first_result["overall_score"],
            second_result["overall_score"],
        )
        self.assertEqual(
            first_result["category_scores"],
            second_result["category_scores"],
        )
        self.assertEqual(
            first_result[
                "priority_recommendations"
            ][0]["issue_code"],
            "missing_csp",
        )

    def test_invented_issue_returns_502(
        self,
    ) -> None:
        app.dependency_overrides[
            get_llm_service
        ] = lambda: FakeAuditLLMService(
            invented_issue=True
        )

        response = self.client.post(
            "/internal/ai/analyze-audit",
            headers=self.headers,
            json=self.payload,
        )

        self.assertEqual(
            response.status_code,
            502,
        )
        self.assertEqual(
            response.json()["detail"],
            "Audit report generation failed.",
        )


if __name__ == "__main__":
    unittest.main(verbosity=2)