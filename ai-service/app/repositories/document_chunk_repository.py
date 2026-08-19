from pgvector import Vector

from app.core.database import database_connection
from app.schemas.document import DocumentChunkResponse


class DocumentNotFoundError(Exception):
    """Raised when the requested document does not exist."""


class DocumentChunkRepository:
    def replace_document_chunks(
        self,
        document_id: int,
        chunks: list[DocumentChunkResponse],
        embeddings: list[list[float]],
    ) -> int:
        if len(chunks) != len(embeddings):
            raise ValueError(
                "Chunk and embedding counts must match."
            )

        chunk_indices = [
            chunk.metadata.chunk_index
            for chunk in chunks
        ]

        if len(chunk_indices) != len(set(chunk_indices)):
            raise ValueError(
                "Chunk indices must be unique."
            )

        if any(
            chunk.metadata.document_id != document_id
            for chunk in chunks
        ):
            raise ValueError(
                "Every chunk must belong to the requested document."
            )

        rows = [
            (
                document_id,
                chunk.metadata.chunk_index,
                chunk.metadata.page_number,
                chunk.metadata.source,
                chunk.text,
                Vector(embedding),
            )
            for chunk, embedding in zip(
                chunks,
                embeddings,
                strict=True,
            )
        ]

        with database_connection() as connection:
            with connection.cursor() as cursor:
                cursor.execute(
                    """
                    SELECT 1
                    FROM documents
                    WHERE id = %s
                    """,
                    (document_id,),
                )

                if cursor.fetchone() is None:
                    raise DocumentNotFoundError(
                        f"Document {document_id} was not found."
                    )

                cursor.execute(
                    """
                    DELETE FROM document_chunks
                    WHERE document_id = %s
                    """,
                    (document_id,),
                )

                cursor.executemany(
                    """
                    INSERT INTO document_chunks (
                        document_id,
                        chunk_index,
                        page_number,
                        source,
                        content,
                        embedding,
                        created_at,
                        updated_at
                    )
                    VALUES (
                        %s,
                        %s,
                        %s,
                        %s,
                        %s,
                        %s,
                        CURRENT_TIMESTAMP,
                        CURRENT_TIMESTAMP
                    )
                    """,
                    rows,
                )

        return len(rows)