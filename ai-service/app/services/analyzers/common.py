from dataclasses import dataclass, field
from typing import Any, Literal


Severity = Literal["low", "medium", "high"]


@dataclass(frozen=True)
class AnalyzerFinding:
    code: str
    title: str
    message: str
    severity: Severity
    page_url: str | None = None
    details: dict[str, Any] = field(default_factory=dict)


@dataclass(frozen=True)
class AnalyzerSummary:
    total_checks: int
    passed_checks: int
    failed_checks: int
    high: int
    medium: int
    low: int
    score: int


def build_summary(
    *,
    total_checks: int,
    findings: list[AnalyzerFinding],
) -> AnalyzerSummary:
    failed_checks = min(len(findings), total_checks)
    passed_checks = max(total_checks - failed_checks, 0)

    score = (
        round((passed_checks / total_checks) * 100)
        if total_checks > 0
        else 0
    )

    return AnalyzerSummary(
        total_checks=total_checks,
        passed_checks=passed_checks,
        failed_checks=failed_checks,
        high=sum(
            finding.severity == "high"
            for finding in findings
        ),
        medium=sum(
            finding.severity == "medium"
            for finding in findings
        ),
        low=sum(
            finding.severity == "low"
            for finding in findings
        ),
        score=score,
    )
