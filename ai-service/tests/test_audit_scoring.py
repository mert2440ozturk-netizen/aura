import unittest

from app.services.audit import (
    AuditScoringError,
    AuditScoringService,
)


class AuditScoringServiceTest(
    unittest.TestCase
):
    WEIGHTS = {
        "seo": 0.25,
        "security": 0.30,
        "performance": 0.25,
        "accessibility": 0.20,
    }

    def setUp(self) -> None:
        self.service = AuditScoringService(
            weights=self.WEIGHTS
        )

    def test_calculates_weighted_score(
        self,
    ) -> None:
        result = self.service.calculate(
            seo=80,
            security=70,
            performance=60,
            accessibility=90,
        )

        self.assertEqual(
            result["weighted_scores"],
            {
                "seo": 20.0,
                "security": 21.0,
                "performance": 15.0,
                "accessibility": 18.0,
            },
        )

        self.assertEqual(
            result["overall_score"],
            74.0,
        )

    def test_same_input_is_deterministic(
        self,
    ) -> None:
        input_scores = {
            "seo": 82.5,
            "security": 76.0,
            "performance": 91.5,
            "accessibility": 68.0,
        }

        first_result = self.service.calculate(
            **input_scores
        )

        second_result = self.service.calculate(
            **input_scores
        )

        self.assertEqual(
            first_result,
            second_result,
        )

    def test_accepts_boundary_scores(
        self,
    ) -> None:
        minimum_result = self.service.calculate(
            seo=0,
            security=0,
            performance=0,
            accessibility=0,
        )

        maximum_result = self.service.calculate(
            seo=100,
            security=100,
            performance=100,
            accessibility=100,
        )

        self.assertEqual(
            minimum_result["overall_score"],
            0,
        )

        self.assertEqual(
            maximum_result["overall_score"],
            100,
        )

    def test_rejects_invalid_score(
        self,
    ) -> None:
        with self.assertRaises(
            AuditScoringError
        ):
            self.service.calculate(
                seo=101,
                security=80,
                performance=80,
                accessibility=80,
            )

    def test_rejects_invalid_weights(
        self,
    ) -> None:
        with self.assertRaises(
            AuditScoringError
        ):
            AuditScoringService(
                weights={
                    "seo": 0.40,
                    "security": 0.30,
                    "performance": 0.25,
                    "accessibility": 0.20,
                }
            )


if __name__ == "__main__":
    unittest.main(verbosity=2)