from abc import ABC, abstractmethod
from dataclasses import dataclass
from pathlib import Path
from typing import Literal

ExtractionMethod = Literal["text", "ocr"]

@dataclass(frozen=True)
class ParsedSection:
    text: str
    page_number: int | None = None
    sheet_name: str | None = None
    extraction_method: ExtractionMethod = "text"

@dataclass(frozen=True)
class ParseResult:
    file_type: str
    sections: list[ParsedSection]
    page_count: int | None = None

    @property
    def full_text(self) -> str:
        return "\n\n".join(
            section.text
            for section in self.sections
            if section.text
        )

class BaseParser(ABC):
    @abstractmethod
    def parse(self, file_path: Path) -> ParseResult:
        """Dosyayı ayrıştırır ve standart bir sonuç döndürür."""

    @staticmethod
    def validate_file(file_path: Path) -> None:
        if not file_path.exists():
            raise FileNotFoundError(
                f"Dosya bulunamadı: {file_path}"
            )

        if not file_path.is_file():
            raise ValueError(
                f"Verilen yol bir dosya değil: {file_path}"
            )