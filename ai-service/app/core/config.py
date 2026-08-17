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