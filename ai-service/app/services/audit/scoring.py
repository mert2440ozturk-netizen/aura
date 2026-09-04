from collections.abc import Mapping
from math import isfinite

class AuditScoringError(ValueError):
    pass


class AuditScoringService:
    CATEGORIES = (
        "seo",
        "security",
        "performance",
        "accessibility",
    )

    def __init__(
        self,
        weights: Mapping[
            str,
            float,
        ] | None = None,
    ) -> None:
        if weights is None:
            from app.core.config import (
                AUDIT_SCORE_WEIGHTS,
            )

            selected_weights = (
                AUDIT_SCORE_WEIGHTS
            )
        else:
            selected_weights = weights

        self.weights = {
            category: float(
                selected_weights[category]
            )
            for category in self.CATEGORIES
        }

        self._validate_weights()

    def calculate(
        self,
        *,
        seo: float,
        security: float,
        performance: float,
        accessibility: float,
    ) -> dict:
        category_scores = {
            "seo": self._validate_score(
                "seo",
                seo,
            ),
            "security": self._validate_score(
                "security",
                security,
            ),
            "performance": self._validate_score(
                "performance",
                performance,
            ),
            "accessibility": self._validate_score(
                "accessibility",
                accessibility,
            ),
        }

        weighted_scores = {
            category: round(
                category_scores[category]
                * self.weights[category],
                2,
            )
            for category in self.CATEGORIES
        }

        overall_score = round(
            sum(weighted_scores.values()),
            2,
        )

        return {
            "category_scores": category_scores,
            "weights": self.weights.copy(),
            "weighted_scores": weighted_scores,
            "overall_score": overall_score,
        }

    def _validate_weights(self) -> None:
        if set(self.weights) != set(
            self.CATEGORIES
        ):
            raise AuditScoringError(
                "All audit score weights "
                "must be provided."
            )

        if any(
            not isfinite(weight)
            or weight < 0
            or weight > 1
            for weight in self.weights.values()
        ):
            raise AuditScoringError(
                "Audit score weights must be "
                "between 0 and 1."
            )

        if abs(
            sum(self.weights.values()) - 1
        ) > 0.000001:
            raise AuditScoringError(
                "Audit score weights must add "
                "up to 1."
            )

    @staticmethod
    def _validate_score(
        category: str,
        score: float,
    ) -> float:
        normalized_score = float(score)

        if (
            not isfinite(normalized_score)
            or normalized_score < 0
            or normalized_score > 100
        ):
            raise AuditScoringError(
                f"{category} score must be "
                "between 0 and 100."
            )

        return normalized_score