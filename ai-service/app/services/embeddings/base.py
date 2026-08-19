from abc import ABC, abstractmethod


class EmbeddingServiceInterface(ABC):
    def embed_text(self, text: str) -> list[float]:
        """Convert one text into an embedding vector."""
        return self.embed_texts([text])[0]

    @abstractmethod
    def embed_texts(
        self,
        texts: list[str],
    ) -> list[list[float]]:
        """Convert multiple texts into embedding vectors."""
        pass