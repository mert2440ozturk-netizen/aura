import io
from pathlib import Path

import pymupdf
import pytesseract
from PIL import Image

from app.parsers.base import (
    BaseParser,
    ParsedSection,
    ParseResult,
)


class PdfParser(BaseParser):
    MIN_TEXT_CHARACTERS = 20
    OCR_DPI = 300

    def parse(self, file_path: Path) -> ParseResult:
        self.validate_file(file_path)

        sections: list[ParsedSection] = []

        try:
            with pymupdf.open(file_path) as document:
                if document.needs_pass:
                    raise ValueError(
                        "Parola korumalı PDF dosyaları işlenemez."
                    )

                page_count = len(document)

                for page_index, page in enumerate(document):
                    page_number = page_index + 1
                    text = self._normalize_text(
                        page.get_text("text")
                    )
                    extraction_method = "text"

                    if not self._has_sufficient_text(text):
                        text = self._extract_with_ocr(page)
                        extraction_method = "ocr"

                    sections.append(
                        ParsedSection(
                            text=text,
                            page_number=page_number,
                            extraction_method=extraction_method,
                        )
                    )

        except (
            pymupdf.FileDataError,
            pymupdf.EmptyFileError,
        ) as exception:
            raise ValueError(
                "PDF dosyası okunamadı veya geçersiz."
            ) from exception

        result = ParseResult(
            file_type="pdf",
            sections=sections,
            page_count=page_count,
        )

        if not result.full_text.strip():
            raise ValueError(
                "PDF dosyasından herhangi bir metin çıkarılamadı."
            )

        return result

    def _has_sufficient_text(self, text: str) -> bool:
        text_without_spaces = "".join(text.split())

        return (
            len(text_without_spaces)
            >= self.MIN_TEXT_CHARACTERS
        )

    def _extract_with_ocr(
        self,
        page: pymupdf.Page,
    ) -> str:
        pixmap = page.get_pixmap(
            dpi=self.OCR_DPI,
            alpha=False,
        )

        image = Image.open(
            io.BytesIO(pixmap.tobytes("png"))
        )

        ocr_text = pytesseract.image_to_string(
            image,
            lang="tur",
        )

        return self._normalize_text(ocr_text)

    @staticmethod
    def _normalize_text(text: str) -> str:
        cleaned_lines = [
            line.strip()
            for line in text.splitlines()
            if line.strip()
        ]

        return "\n".join(cleaned_lines)