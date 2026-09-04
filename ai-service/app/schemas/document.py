from typing import Literal

from pydantic import BaseModel, Field


class DocumentProcessRequest(BaseModel):
    document_id: int = Field(gt=0)
    file_path: str = Field(min_length=1)
    mime_type: str = Field(min_length=1)


class DocumentSectionResponse(BaseModel):
    text: str
    page_number: int | None = None
    sheet_name: str | None = None
    extraction_method: Literal["text", "ocr"]


class DocumentChunkMetadataResponse(BaseModel):
    document_id: int
    page_number: int | None = None
    chunk_index: int
    source: str


class DocumentChunkResponse(BaseModel):
    text: str
    metadata: DocumentChunkMetadataResponse


class DocumentProcessResponse(BaseModel):
    document_id: int
    status: Literal["processed"]
    message: str
    file_type: Literal["pdf", "docx", "xlsx", "txt"]
    page_count: int | None = None
    text: str
    sections: list[DocumentSectionResponse]
    chunk_count: int
    chunks: list[DocumentChunkResponse]


class DocumentEmbedRequest(BaseModel):
    document_id: int = Field(gt=0)

    chunks: list[DocumentChunkResponse] = Field(
        min_length=1
    )


class DocumentEmbedResponse(BaseModel):
    document_id: int
    status: Literal["embedded"]
    message: str
    chunk_count: int = Field(ge=1)
    embedding_dimension: int = Field(gt=0)