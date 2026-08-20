from abc import ABC, abstractmethod


class LLMServiceInterface(ABC):
    @abstractmethod
    def answer_question(
        self,
        question: str,
        context: str,
    ) -> str:
        """Answer a question using the supplied context."""
        pass