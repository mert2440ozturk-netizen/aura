from functools import lru_cache

from app.services.llm.base import LLMServiceInterface
from app.services.llm.groq_service import GroqLLMService


@lru_cache(maxsize=1)
def get_llm_service() -> LLMServiceInterface:
    return GroqLLMService()