import unittest
from unittest.mock import Mock, patch

from fastapi.testclient import TestClient

from app.api.internal_rag import NOT_FOUND_ANSWER
from app.core.config import INTERNAL_API_KEY
from app.main import app
from app.schemas.rag import (
    RagAnswerRequest,
    RagSearchResult,
)
from app.services.embeddings import get_embedding_service
from app.services.llm import get_llm_service
from pydantic import ValidationError

class RagApiTest(unittest.TestCase):
    def setUp(self) -> None:
        self.embedding_service = Mock()
        self.embedding_service.embed_text.return_value = (
            [0.1] * 384
        )

        self.llm_service = Mock()
        self.llm_service.answer_question.return_value = (
            "AURA, yüklenen belgeleri işler."
        )

        app.dependency_overrides[
            get_embedding_service
        ] = lambda: self.embedding_service

        app.dependency_overrides[
            get_llm_service
        ] = lambda: self.llm_service

        self.client = TestClient(app)

        self.headers = {
            "X-Internal-API-Key": INTERNAL_API_KEY,
        }

    def tearDown(self) -> None:
        app.dependency_overrides.clear()
        self.client.close()

    def test_answer_request_accepts_cross_analysis_prompt(
        self,
    ) -> None:
        question = "Çapraz analiz verisi. " * 150

        request = RagAnswerRequest(
            question=question,
            document_ids=[9],
        )

        self.assertGreater(
            len(request.question),
            1000,
        )

        with self.assertRaises(ValidationError):
            RagAnswerRequest(
                question="a" * 8001,
                document_ids=[9],
            )

    def test_answer_returns_answer_and_sources(
        self,
    ) -> None:
        search_result = self._create_search_result(
            similarity_score=0.80
        )

        with patch(
            "app.api.internal_rag."
            "DocumentChunkRepository"
        ) as repository_class:
            repository = repository_class.return_value

            repository.search_similar_chunks.return_value = [
                search_result
            ]

            response = self.client.post(
                "/internal/rag/answer",
                headers=self.headers,
                json={
                    "question": "AURA nedir?",
                    "top_k": 3,
                    "document_ids": [6],
                },
            )

        self.assertEqual(response.status_code, 200)

        response_data = response.json()

        self.assertEqual(
            response_data["status"],
            "answered",
        )

        self.assertEqual(
            len(response_data["sources"]),
            1,
        )

        self.assertEqual(
            response_data["sources"][0]["document_id"],
            6,
        )

        self.llm_service \
            .answer_question.assert_called_once()

        repository.search_similar_chunks \
            .assert_called_once_with(
                query_embedding=(
                    self.embedding_service
                    .embed_text.return_value
                ),
                top_k=3,
                document_ids=[6],
            )

    def test_unrelated_question_returns_not_found(
        self,
    ) -> None:
        search_result = self._create_search_result(
            similarity_score=0.12
        )

        with patch(
            "app.api.internal_rag."
            "DocumentChunkRepository"
        ) as repository_class:
            repository = repository_class.return_value

            repository.search_similar_chunks.return_value = [
                search_result
            ]

            response = self.client.post(
                "/internal/rag/answer",
                headers=self.headers,
                json={
                    "question": (
                        "Fransa'nın başkenti neresidir?"
                    ),
                    "top_k": 3,
                },
            )

        self.assertEqual(response.status_code, 200)

        response_data = response.json()

        self.assertEqual(
            response_data["status"],
            "not_found",
        )

        self.assertEqual(
            response_data["answer"],
            NOT_FOUND_ANSWER,
        )

        self.assertEqual(
            response_data["sources"],
            [],
        )

        self.llm_service \
            .answer_question.assert_not_called()

    def test_top_k_greater_than_twenty_returns_422(
        self,
    ) -> None:
        response = self.client.post(
            "/internal/rag/answer",
            headers=self.headers,
            json={
                "question": "AURA nedir?",
                "top_k": 21,
            },
        )

        self.assertEqual(response.status_code, 422)

    def test_llm_failure_returns_502(
        self,
    ) -> None:
        self.llm_service.answer_question.side_effect = (
            RuntimeError("LLM failed.")
        )

        search_result = self._create_search_result(
            similarity_score=0.80
        )

        with patch(
            "app.api.internal_rag."
            "DocumentChunkRepository"
        ) as repository_class:
            repository = repository_class.return_value

            repository.search_similar_chunks.return_value = [
                search_result
            ]

            response = self.client.post(
                "/internal/rag/answer",
                headers=self.headers,
                json={
                    "question": "AURA nedir?",
                    "top_k": 3,
                },
            )

        self.assertEqual(response.status_code, 502)

        self.assertEqual(
            response.json(),
            {"detail": "LLM operation failed."},
        )

    def test_missing_api_key_returns_401(
        self,
    ) -> None:
        response = self.client.post(
            "/internal/rag/answer",
            json={
                "question": "AURA nedir?",
                "top_k": 3,
            },
        )

        self.assertEqual(response.status_code, 401)

    def test_invalid_document_id_returns_422(
        self,
    ) -> None:
        response = self.client.post(
            "/internal/rag/answer",
            headers=self.headers,
            json={
                "question": "AURA nedir?",
                "top_k": 3,
                "document_ids": [0],
            },
        )

        self.assertEqual(response.status_code, 422)

    @staticmethod
    def _create_search_result(
        similarity_score: float,
    ) -> RagSearchResult:
        return RagSearchResult(
            document_id=6,
            chunk_index=890,
            page_number=90,
            source="tests/rag-source",
            content=(
                "AURA yüklenen belgeleri işler."
            ),
            similarity_score=similarity_score,
        )


if __name__ == "__main__":
    unittest.main(verbosity=2)