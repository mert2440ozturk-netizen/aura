from typing import Literal

from pydantic import BaseModel, Field


class DocumentProcessRequest(BaseModel):
    document_id: int = Field(gt=0)
    file_path: str = Field(min_length=1)
    mime_type: str = Field(min_length=1)


class DocumentProcessResponse(BaseModel):
    document_id: int
    status: Literal["processed"]
    message: str