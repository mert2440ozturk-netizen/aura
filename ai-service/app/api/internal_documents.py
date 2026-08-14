from fastapi import APIRouter, Depends

from app.core.security import verify_internal_api_key
from app.schemas.document import (
    DocumentProcessRequest,
    DocumentProcessResponse,
)

router = APIRouter(
    prefix="/internal/documents",
    tags=["Internal Documents"],
    dependencies=[Depends(verify_internal_api_key)], # router’daki bütün endpoint’lere güvenlik kontrolünü uygular. ""/health" bu router’ın dışında olduğu için anahtar istemeyecek. Docker healthcheck çalışmaya devam edecek.
)


@router.post(
    "/process",
    response_model=DocumentProcessResponse,
)
def process_document(
    payload: DocumentProcessRequest,
) -> DocumentProcessResponse:
    return DocumentProcessResponse(
        document_id=payload.document_id,
        status="processed",
        message="Document processing simulation completed.",
    )