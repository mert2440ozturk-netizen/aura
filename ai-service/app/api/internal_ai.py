from groq import APIError as GroqAPIError

from fastapi import (
    APIRouter,
    Depends,
    HTTPException,
    status,
)

from app.core.security import (
    verify_internal_api_key,
)
from app.schemas.audit import (
    AuditAnalyzeRequest,
    AuditAnalyzeResponse,
)
from app.services.audit import (
    AuditReportError,
    AuditReportService,
    AuditScoringError,
    AuditScoringService,
)
from app.services.llm import (
    LLMServiceInterface,
    get_llm_service,
)


router = APIRouter(
    prefix="/internal/ai",
    tags=["Internal AI"],
    dependencies=[
        Depends(verify_internal_api_key)
    ],
)


@router.post(
    "/analyze-audit",
    response_model=AuditAnalyzeResponse,
)
def analyze_audit(
    payload: AuditAnalyzeRequest,
    llm_service: LLMServiceInterface = Depends(
        get_llm_service
    ),
) -> AuditAnalyzeResponse:
    category_results = {
        "seo": payload.seo,
        "security": payload.security,
        "performance": payload.performance,
        "accessibility": payload.accessibility,
    }

    try:
        scoring_result = (
            AuditScoringService().calculate(
                seo=payload.seo.score,
                security=payload.security.score,
                performance=(
                    payload.performance.score
                ),
                accessibility=(
                    payload.accessibility.score
                ),
            )
        )

        technical_data = {
            "website_id": payload.website_id,
            "scan_id": payload.scan_id,
            "scoring": scoring_result,
            "categories": {
                category: result.model_dump(
                    mode="json"
                )
                for category, result
                in category_results.items()
            },
        }

        report = AuditReportService(
            llm_service
        ).generate_report(
            technical_data
        )

    except AuditScoringError as exception:
        raise HTTPException(
            status_code=(
                status.HTTP_422_UNPROCESSABLE_ENTITY
            ),
            detail=str(exception),
        ) from exception

    except (
        GroqAPIError,
        AuditReportError,
        RuntimeError,
    ) as exception:
        raise HTTPException(
            status_code=status.HTTP_502_BAD_GATEWAY,
            detail="Audit report generation failed.",
        ) from exception

    return AuditAnalyzeResponse(
        website_id=payload.website_id,
        scan_id=payload.scan_id,
        status="analyzed",
        overall_score=(
            scoring_result["overall_score"]
        ),
        category_scores=(
            scoring_result["category_scores"]
        ),
        weights=scoring_result["weights"],
        weighted_scores=(
            scoring_result["weighted_scores"]
        ),
        general_assessment=(
            report["general_assessment"]
        ),
        priority_recommendations=(
            report["priority_recommendations"]
        ),
    )