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
from app.processors import (
    TextChunker,
    TextCleaner,
)
from app.schemas.document import (
    DocumentChunkMetadataResponse,
    DocumentChunkResponse,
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

    cleaned_sections: list[DocumentSectionResponse] = []
    cleaned_text_parts: list[str] = []

    for section in result.sections:
        cleaned_text = TextCleaner.clean(
            section.text
        )

        if not cleaned_text:
            continue

        cleaned_text_parts.append(cleaned_text)

        cleaned_sections.append(
            DocumentSectionResponse(
                text=cleaned_text,
                page_number=section.page_number,
                sheet_name=section.sheet_name,
                extraction_method=section.extraction_method,
            )
        )

    document_chunks = TextChunker().chunk_document(
        result=result,
        document_id=payload.document_id,
        source=payload.file_path,
    )

    chunk_responses = [
        DocumentChunkResponse(
            text=chunk.text,
            metadata=DocumentChunkMetadataResponse(
                document_id=chunk.metadata.document_id,
                page_number=chunk.metadata.page_number,
                chunk_index=chunk.metadata.chunk_index,
                source=chunk.metadata.source,
            ),
        )
        for chunk in document_chunks
    ]

    return DocumentProcessResponse(
        document_id=payload.document_id,
        status="processed",
        message="Document processed successfully.",
        file_type=result.file_type,
        page_count=result.page_count,
        text="\n\n".join(cleaned_text_parts),
        sections=cleaned_sections,
        chunk_count=len(chunk_responses),
        chunks=chunk_responses,
    )