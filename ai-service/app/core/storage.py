from pathlib import Path

from app.core.config import DOCUMENT_STORAGE_ROOT


class InvalidDocumentPathError(ValueError):
    pass


def resolve_document_path(file_path: str) -> Path:
    if not file_path.strip():
        raise InvalidDocumentPathError(
            "Doküman yolu boş olamaz."
        )

    resolved_path = (
        DOCUMENT_STORAGE_ROOT / file_path
    ).resolve()

    try:
        resolved_path.relative_to(
            DOCUMENT_STORAGE_ROOT
        )
    except ValueError as exception:
        raise InvalidDocumentPathError(
            "Doküman yolu izin verilen depolama "
            "alanının dışında."
        ) from exception

    if not resolved_path.exists():
        raise FileNotFoundError(
            f"Doküman dosyası bulunamadı: {file_path}"
        )

    if not resolved_path.is_file():
        raise InvalidDocumentPathError(
            "Belirtilen doküman yolu bir dosya değil."
        )

    return resolved_path