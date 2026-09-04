import os
from pathlib import Path


def _read_required_setting(name: str) -> str:
    value = os.getenv(name)

    if not value:
        raise RuntimeError(
            f"{name} environment variable is not configured."
        )

    return value


def _read_integer_setting(
    name: str,
    default: int,
) -> int:
    raw_value = os.getenv(name, str(default))

    try:
        return int(raw_value)
    except ValueError as exception:
        raise RuntimeError(
            f"{name} must be an integer."
        ) from exception


def _read_float_setting(
    name: str,
    default: float,
) -> float:
    raw_value = os.getenv(name, str(default))

    try:
        return float(raw_value)
    except ValueError as exception:
        raise RuntimeError(
            f"{name} must be a number."
        ) from exception

INTERNAL_API_KEY = _read_required_setting(
    "INTERNAL_API_KEY"
)

LLM_API_KEY = _read_required_setting(
    "LLM_API_KEY"
)

LLM_MODEL = os.getenv(
    "LLM_MODEL",
    "openai/gpt-oss-120b",
).strip()

if not LLM_MODEL:
    raise RuntimeError(
        "LLM_MODEL cannot be empty."
    )

RAG_MIN_SIMILARITY = _read_float_setting(
    "RAG_MIN_SIMILARITY",
    0.25,
)

if not -1 <= RAG_MIN_SIMILARITY <= 1:
    raise RuntimeError(
        "RAG_MIN_SIMILARITY must be between -1 and 1."
    )

AUDIT_SCORE_WEIGHTS = {
    "seo": _read_float_setting(
        "AUDIT_SEO_WEIGHT",
        0.25,
    ),
    "security": _read_float_setting(
        "AUDIT_SECURITY_WEIGHT",
        0.30,
    ),
    "performance": _read_float_setting(
        "AUDIT_PERFORMANCE_WEIGHT",
        0.25,
    ),
    "accessibility": _read_float_setting(
        "AUDIT_ACCESSIBILITY_WEIGHT",
        0.20,
    ),
}

if any(
    weight < 0 or weight > 1
    for weight in AUDIT_SCORE_WEIGHTS.values()
):
    raise RuntimeError(
        "Audit score weights must be "
        "between 0 and 1."
    )

if abs(
    sum(AUDIT_SCORE_WEIGHTS.values()) - 1
) > 0.000001:
    raise RuntimeError(
        "Audit score weights must add up to 1."
    )

DB_HOST = _read_required_setting("DB_HOST")
DB_PORT = _read_integer_setting("DB_PORT", 5432)
DB_DATABASE = _read_required_setting("DB_DATABASE")
DB_USERNAME = _read_required_setting("DB_USERNAME")
DB_PASSWORD = _read_required_setting("DB_PASSWORD")

_document_storage_path = _read_required_setting(
    "DOCUMENT_STORAGE_PATH"
)

DOCUMENT_STORAGE_ROOT = Path(
    _document_storage_path
).resolve()

if not DOCUMENT_STORAGE_ROOT.is_dir():
    raise RuntimeError(
        "Configured document storage directory "
        "does not exist."
    )


CHUNK_SIZE = _read_integer_setting(
    "CHUNK_SIZE",
    1000,
)

CHUNK_OVERLAP = _read_integer_setting(
    "CHUNK_OVERLAP",
    150,
)

if CHUNK_SIZE <= 0:
    raise RuntimeError(
        "CHUNK_SIZE must be greater than zero."
    )

if CHUNK_OVERLAP < 0:
    raise RuntimeError(
        "CHUNK_OVERLAP cannot be negative."
    )

if CHUNK_OVERLAP >= CHUNK_SIZE:
    raise RuntimeError(
        "CHUNK_OVERLAP must be smaller than CHUNK_SIZE."
    )