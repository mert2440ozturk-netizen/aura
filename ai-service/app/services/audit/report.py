import json

from typing import Protocol

class AuditLLMServiceProtocol(Protocol):
    def answer_question(
        self,
        question: str,
        context: str,
    ) -> str:
        ...


AUDIT_REPORT_REQUEST = """
Analyze only the technical audit data provided in
the context.

Return valid JSON with exactly this structure:
{
  "general_assessment": "Turkish assessment",
  "priority_recommendations": [
    {
      "issue_code": "existing_issue_code",
      "recommendation": "Turkish recommendation"
    }
  ]
}

Rules:
- Write the assessment and recommendations in Turkish.
- Do not invent findings that are absent from the data.
- Every recommendation must reference an issue_code
  that exists in the provided audit data.
- Order recommendations from highest to lowest priority.
- If there are no issues, return an empty recommendation
  list.
- Do not wrap the JSON in Markdown.
""".strip()


class AuditReportError(RuntimeError):
    pass


class AuditReportService:
    CATEGORIES = (
        "seo",
        "security",
        "performance",
        "accessibility",
    )

    def __init__(
        self,
        llm_service: AuditLLMServiceProtocol,
    ) -> None:
        self.llm_service = llm_service

    def generate_report(
        self,
        technical_data: dict,
    ) -> dict:
        context = json.dumps(
            technical_data,
            ensure_ascii=False,
            sort_keys=True,
            separators=(",", ":"),
        )

        raw_response = (
            self.llm_service.answer_question(
                question=AUDIT_REPORT_REQUEST,
                context=context,
            )
        )

        parsed_response = (
            self._parse_json_response(
                raw_response
            )
        )

        allowed_issue_codes = (
            self._collect_issue_codes(
                technical_data
            )
        )

        return self._validate_report(
            parsed_response,
            allowed_issue_codes,
        )

    @staticmethod
    def _parse_json_response(
        raw_response: str,
    ) -> dict:
        cleaned_response = (
            raw_response.strip()
        )

        if cleaned_response.startswith("```"):
            lines = cleaned_response.splitlines()

            if (
                lines
                and lines[0].startswith("```")
            ):
                lines = lines[1:]

            if (
                lines
                and lines[-1].strip() == "```"
            ):
                lines = lines[:-1]

            cleaned_response = "\n".join(
                lines
            ).strip()

        try:
            parsed_response = json.loads(
                cleaned_response
            )
        except json.JSONDecodeError as exception:
            raise AuditReportError(
                "LLM returned invalid JSON."
            ) from exception

        if not isinstance(parsed_response, dict):
            raise AuditReportError(
                "LLM report must be a JSON object."
            )

        return parsed_response

    def _collect_issue_codes(
        self,
        technical_data: dict,
    ) -> set[str]:
        issue_codes: set[str] = set()

        categories = technical_data.get(
            "categories",
            {},
        )

        if not isinstance(categories, dict):
            return issue_codes

        for category in self.CATEGORIES:
            category_data = categories.get(
                category,
                {},
            )

            if not isinstance(
                category_data,
                dict,
            ):
                continue

            issues = category_data.get(
                "issues",
                [],
            )

            if not isinstance(issues, list):
                continue

            for issue in issues:
                if not isinstance(issue, dict):
                    continue

                issue_code = issue.get("code")

                if (
                    isinstance(issue_code, str)
                    and issue_code.strip()
                ):
                    issue_codes.add(
                        issue_code.strip()
                    )

        return issue_codes

    @staticmethod
    def _validate_report(
        parsed_response: dict,
        allowed_issue_codes: set[str],
    ) -> dict:
        general_assessment = (
            parsed_response.get(
                "general_assessment"
            )
        )

        recommendations = (
            parsed_response.get(
                "priority_recommendations"
            )
        )

        if (
            not isinstance(
                general_assessment,
                str,
            )
            or not general_assessment.strip()
        ):
            raise AuditReportError(
                "General assessment is missing."
            )

        if not isinstance(
            recommendations,
            list,
        ):
            raise AuditReportError(
                "Priority recommendations must "
                "be a list."
            )

        validated_recommendations = []

        for recommendation in recommendations:
            if not isinstance(
                recommendation,
                dict,
            ):
                raise AuditReportError(
                    "Each recommendation must "
                    "be an object."
                )

            issue_code = recommendation.get(
                "issue_code"
            )

            recommendation_text = (
                recommendation.get(
                    "recommendation"
                )
            )

            if (
                not isinstance(issue_code, str)
                or issue_code
                not in allowed_issue_codes
            ):
                raise AuditReportError(
                    "LLM referenced an unknown "
                    "audit issue."
                )

            if (
                not isinstance(
                    recommendation_text,
                    str,
                )
                or not recommendation_text.strip()
            ):
                raise AuditReportError(
                    "Recommendation text is "
                    "missing."
                )

            validated_recommendations.append(
                {
                    "issue_code": issue_code,
                    "recommendation": (
                        recommendation_text.strip()
                    ),
                }
            )

        return {
            "general_assessment": (
                general_assessment.strip()
            ),
            "priority_recommendations": (
                validated_recommendations
            ),
        }