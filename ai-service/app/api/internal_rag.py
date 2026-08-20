from groq import APIError as GroqAPIError
from psycopg import Error as DatabaseError

from fastapi import (
    APIRouter,
    Depends,
    HTTPException,
    status,
)

from app.core.config import RAG_MIN_SIMILARITY
from app.core.security import verify_internal_api_key
from app.repositories import DocumentChunkRepository
from app.schemas.rag import (
    RagAnswerRequest,
    RagAnswerResponse,
    RagAnswerSource,
    RagSearchRequest,
    RagSearchResponse,
    RagSearchResult,
)
from app.services.embeddings import (
    EmbeddingServiceInterface,
    get_embedding_service,
)
from app.services.llm import (
    LLMServiceInterface,
    get_llm_service,
)


NOT_FOUND_ANSWER = (
    "Bu bilgi yüklenen dokümanlar "
    "içerisinde bulunamadı."
)


router = APIRouter(
    prefix="/internal/rag",
    tags=["Internal RAG"],
    dependencies=[Depends(verify_internal_api_key)],
)


def clean_question(question: str) -> str:
    cleaned_question = question.strip()

    if not cleaned_question:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="Question cannot be empty.",
        )

    return cleaned_question


def build_context(
    results: list[RagSearchResult],
) -> str:
    context_parts = []

    for position, result in enumerate(
        results,
        start=1,
    ):
        page_number = (
            result.page_number
            if result.page_number is not None
            else "bilinmiyor"
        )

        context_parts.append(
            (
                f"BAĞLAM PARÇASI {position}\n"
                f"Belge: {result.document_id}\n"
                f"Sayfa: {page_number}\n"
                f"İçerik:\n{result.content}"
            )
        )

    return "\n\n".join(context_parts)


@router.post(
    "/search",
    response_model=RagSearchResponse,
)
def search_similar_chunks(
    payload: RagSearchRequest,
    embedding_service: EmbeddingServiceInterface = Depends(
        get_embedding_service
    ),
) -> RagSearchResponse:
    question = clean_question(payload.question)

    try:
        query_embedding = embedding_service.embed_text(
            question
        )

        results = (
            DocumentChunkRepository()
            .search_similar_chunks(
                query_embedding=query_embedding,
                top_k=payload.top_k,
                document_ids=payload.document_ids,
            )
        )

    except ValueError as exception:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exception),
        ) from exception

    except DatabaseError as exception:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="Database operation failed.",
        ) from exception

    return RagSearchResponse(
        question=question,
        result_count=len(results),
        results=results,
    )


@router.post(
    "/answer",
    response_model=RagAnswerResponse,
)
def answer_question(
    payload: RagAnswerRequest,
    embedding_service: EmbeddingServiceInterface = Depends(
        get_embedding_service
    ),
    llm_service: LLMServiceInterface = Depends(
        get_llm_service
    ),
) -> RagAnswerResponse:
    question = clean_question(payload.question)

    try:
        query_embedding = embedding_service.embed_text(
            question
        )

        search_results = (
            DocumentChunkRepository()
            .search_similar_chunks(
                query_embedding=query_embedding,
                top_k=payload.top_k,
                document_ids=payload.document_ids,
            )
        )

        relevant_results = [
            result
            for result in search_results
            if result.similarity_score
            >= RAG_MIN_SIMILARITY
        ]

        if not relevant_results:
            return RagAnswerResponse(
                question=question,
                answer=NOT_FOUND_ANSWER,
                status="not_found",
                sources=[],
            )

        context = build_context(relevant_results)

        answer = llm_service.answer_question(
            question=question,
            context=context,
        )

    except ValueError as exception:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail=str(exception),
        ) from exception

    except DatabaseError as exception:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="Database operation failed.",
        ) from exception

    except (GroqAPIError, RuntimeError) as exception:
        raise HTTPException(
            status_code=status.HTTP_502_BAD_GATEWAY,
            detail="LLM operation failed.",
        ) from exception

    if answer == NOT_FOUND_ANSWER:
        return RagAnswerResponse(
            question=question,
            answer=answer,
            status="not_found",
            sources=[],
        )

    sources = [
        RagAnswerSource(
            document_id=result.document_id,
            chunk_index=result.chunk_index,
            page_number=result.page_number,
            source=result.source,
            similarity_score=result.similarity_score,
        )
        for result in relevant_results
    ]

    return RagAnswerResponse(
        question=question,
        answer=answer,
        status="answered",
        sources=sources,
    )