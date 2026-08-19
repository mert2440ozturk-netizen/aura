from sentence_transformers import SentenceTransformer

from app.services.embeddings.base import (
    EmbeddingServiceInterface,
)


class SentenceTransformerEmbeddingService(
    EmbeddingServiceInterface
):
    def __init__(
        self,
        model_name: str = (
            "sentence-transformers/"
            "paraphrase-multilingual-MiniLM-L12-v2"
        ),
    ) -> None:
        self.model = SentenceTransformer(model_name)

    def embed_texts(
        self,
        texts: list[str],
    ) -> list[list[float]]:
        if not texts:
            return []

        if any(not text.strip() for text in texts):
            raise ValueError(
                "Texts to embed cannot be empty."
            )

        vectors = self.model.encode(
            texts,
            normalize_embeddings=True,
        )

        return vectors.tolist()