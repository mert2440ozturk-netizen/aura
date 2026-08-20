from pgvector import Vector

from app.core.database import database_connection
from app.schemas.document import DocumentChunkResponse
from app.schemas.rag import RagSearchResult


class DocumentNotFoundError(Exception):
    """Raised when the requested document does not exist."""


class DocumentChunkRepository:

    def search_similar_chunks(
        self,
        query_embedding: list[float],
        top_k: int,
    ) -> list[RagSearchResult]:
        if not query_embedding:
            raise ValueError(
                "Query embedding cannot be empty."
            )

        if top_k <= 0:
            raise ValueError(
                "Top-k must be greater than zero."
            )

        query_vector = Vector(query_embedding)

        with database_connection() as connection:
            with connection.cursor() as cursor:
                cursor.execute(
                    """
                    WITH query_vector AS (
                        SELECT %s::vector AS embedding
                    )
                    SELECT
                        document_chunks.document_id,
                        document_chunks.chunk_index,
                        document_chunks.page_number,
                        document_chunks.source,
                        document_chunks.content,
                        1 - (
                            document_chunks.embedding
                            <=> query_vector.embedding
                        ) AS similarity_score
                    FROM document_chunks
                    CROSS JOIN query_vector
                    WHERE document_chunks.embedding IS NOT NULL
                    ORDER BY
                        document_chunks.embedding
                        <=> query_vector.embedding
                    LIMIT %s
                    """,
                    (
                        query_vector,
                        top_k,
                    ),
                )

                rows = cursor.fetchall()

        return [
            RagSearchResult(
                document_id=row[0],
                chunk_index=row[1],
                page_number=row[2],
                source=row[3],
                content=row[4],
                similarity_score=float(row[5]),
            )
            for row in rows
        ]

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