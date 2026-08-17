from fastapi import (
    APIRouter,
    Depends,
    HTTPException,
    status,
)

from app.core.security import verify_internal_api_key
from app.core.storage import (
    InvalidDocumentPathError,
    resolve_document_path,
)
from app.parsers import (
    ParserFactory,
    UnsupportedDocumentTypeError,
)
from app.schemas.document import (
    DocumentProcessRequest,
    DocumentProcessResponse,
    DocumentSectionResponse,
)


router = APIRouter(
    prefix="/internal/documents",
    tags=["Internal Documents"],
    dependencies=[Depends(verify_internal_api_key)],
)


@router.post(
    "/process",
    response_model=DocumentProcessResponse,
)
def process_document(
    payload: DocumentProcessRequest,
) -> DocumentProcessResponse:
    try:
        parser = ParserFactory.create(
            payload.mime_type
        )

        document_path = resolve_document_path(
            payload.file_path
        )

        result = parser.parse(document_path)

    except UnsupportedDocumentTypeError as exception:
        raise HTTPException(
            status_code=status.HTTP_415_UNSUPPORTED_MEDIA_TYPE,
            detail=str(exception),
        ) from exception

    except FileNotFoundError as exception:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail=str(exception),
        ) from exception

    except InvalidDocumentPathError as exception:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail=str(exception),
        ) from exception

    except ValueError as exception:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exception),
        ) from exception

    sections = [
        DocumentSectionResponse(
            text=section.text,
            page_number=section.page_number,
            sheet_name=section.sheet_name,
            extraction_method=section.extraction_method,
        )
        for section in result.sections
    ]

    return DocumentProcessResponse(
        document_id=payload.document_id,
        status="processed",
        message="Document processed successfully.",
        file_type=result.file_type,
        page_count=result.page_count,
        text=result.full_text,
        sections=sections,
    )