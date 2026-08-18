import os
from pathlib import Path


INTERNAL_API_KEY = os.getenv("INTERNAL_API_KEY")

if not INTERNAL_API_KEY:
    raise RuntimeError(
        "INTERNAL_API_KEY environment variable is not configured."
    )


_document_storage_path = os.getenv(
    "DOCUMENT_STORAGE_PATH"
)

if not _document_storage_path:
    raise RuntimeError(
        "DOCUMENT_STORAGE_PATH environment variable "
        "is not configured."
    )


DOCUMENT_STORAGE_ROOT = Path(
    _document_storage_path
).resolve()

if not DOCUMENT_STORAGE_ROOT.is_dir():
    raise RuntimeError(
        "Configured document storage directory "
        "does not exist."
    )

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