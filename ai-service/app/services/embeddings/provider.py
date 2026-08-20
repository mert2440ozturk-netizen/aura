from functools import lru_cache

from app.services.embeddings.base import (
    EmbeddingServiceInterface,
)
from app.services.embeddings.sentence_transformer import (
    SentenceTransformerEmbeddingService,
)


@lru_cache(maxsize=1)
def get_embedding_service() -> EmbeddingServiceInterface:
    return SentenceTransformerEmbeddingService()