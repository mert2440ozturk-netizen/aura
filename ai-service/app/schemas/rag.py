from typing import Literal
from pydantic import BaseModel, Field, PositiveInt


class RagSearchRequest(BaseModel):
    question: str = Field(
        min_length=3,
        max_length=1000,
    )

    top_k: int = Field(
        default=5,
        ge=1,
        le=20,
    )

    document_ids: list[PositiveInt] | None = Field(
        default=None,
        min_length=1,
    )


class RagSearchResult(BaseModel):
    document_id: int
    chunk_index: int
    page_number: int | None = None
    source: str
    content: str
    similarity_score: float


class RagSearchResponse(BaseModel):
    question: str
    result_count: int = Field(ge=0)
    results: list[RagSearchResult]


class RagAnswerRequest(BaseModel):
    question: str = Field(
        min_length=3,
        max_length=8000,
    )

    top_k: int = Field(
        default=5,
        ge=1,
        le=20,
    )

    document_ids: list[PositiveInt] | None = Field(
        default=None,
        min_length=1,
    )


class RagAnswerSource(BaseModel):
    document_id: int
    chunk_index: int
    page_number: int | None = None
    source: str
    similarity_score: float


class RagAnswerResponse(BaseModel):
    question: str
    answer: str
    status: Literal[
        "answered",
        "not_found",
    ]
    sources: list[RagAnswerSource]