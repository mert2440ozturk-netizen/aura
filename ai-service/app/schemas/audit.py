from typing import Any, Literal

from pydantic import BaseModel, Field


class AuditTechnicalIssue(BaseModel):
    code: str = Field(
        min_length=1,
        max_length=255,
    )

    severity: Literal[
        "low",
        "medium",
        "high",
    ]

    message: str = Field(
        min_length=1,
        max_length=2000,
    )


class AuditCategoryResult(BaseModel):
    score: float = Field(
        ge=0,
        le=100,
    )

    issues: list[
        AuditTechnicalIssue
    ] = Field(
        default_factory=list,
        max_length=500,
    )

    metrics: dict[
        str,
        Any,
    ] = Field(
        default_factory=dict,
    )


class AuditAnalyzeRequest(BaseModel):
    website_id: int = Field(gt=0)
    scan_id: int = Field(gt=0)

    seo: AuditCategoryResult
    security: AuditCategoryResult
    performance: AuditCategoryResult
    accessibility: AuditCategoryResult


class AuditPriorityRecommendation(BaseModel):
    issue_code: str
    recommendation: str


class AuditAnalyzeResponse(BaseModel):
    website_id: int
    scan_id: int
    status: Literal["analyzed"]

    overall_score: float = Field(
        ge=0,
        le=100,
    )

    category_scores: dict[str, float]
    weights: dict[str, float]
    weighted_scores: dict[str, float]

    general_assessment: str

    priority_recommendations: list[
        AuditPriorityRecommendation
    ]