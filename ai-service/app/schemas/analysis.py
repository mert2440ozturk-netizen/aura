from typing import Any, Literal

from pydantic import BaseModel, Field


Severity = Literal["low", "medium", "high"]


class AnalysisFinding(BaseModel):
    code: str = Field(min_length=1, max_length=100)
    title: str = Field(min_length=1, max_length=150)
    message: str = Field(min_length=1, max_length=500)
    severity: Severity
    page_url: str | None = None
    details: dict[str, Any] = Field(default_factory=dict)


class AnalysisSummary(BaseModel):
    total_checks: int = Field(ge=0)
    passed_checks: int = Field(ge=0)
    failed_checks: int = Field(ge=0)
    high: int = Field(ge=0)
    medium: int = Field(ge=0)
    low: int = Field(ge=0)
    score: int = Field(ge=0, le=100)
