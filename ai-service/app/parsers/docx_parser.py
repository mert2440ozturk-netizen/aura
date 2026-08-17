from pathlib import Path
from zipfile import BadZipFile

from docx import Document
from docx.opc.exceptions import PackageNotFoundError
from docx.table import Table
from docx.text.paragraph import Paragraph

from app.parsers.base import (
    BaseParser,
    ParsedSection,
    ParseResult,
)


class DocxParser(BaseParser):
    def parse(self, file_path: Path) -> ParseResult:
        self.validate_file(file_path)

        extracted_parts: list[str] = []

        try:
            document = Document(file_path)

            for content_block in document.iter_inner_content():
                if isinstance(content_block, Paragraph):
                    paragraph_text = self._clean_text(
                        content_block.text
                    )

                    if paragraph_text:
                        extracted_parts.append(paragraph_text)

                elif isinstance(content_block, Table):
                    table_text = self._extract_table(
                        content_block
                    )

                    if table_text:
                        extracted_parts.append(table_text)

        except (
            PackageNotFoundError,
            BadZipFile,
            ValueError,
        ) as exception:
            raise ValueError(
                "DOCX dosyası okunamadı veya geçersiz."
            ) from exception

        full_text = "\n\n".join(extracted_parts).strip()

        if not full_text:
            raise ValueError(
                "DOCX dosyasından herhangi bir metin çıkarılamadı."
            )

        return ParseResult(
            file_type="docx",
            sections=[
                ParsedSection(
                    text=full_text,
                    extraction_method="text",
                )
            ],
        )

    def _extract_table(self, table: Table) -> str:
        extracted_rows: list[str] = []

        for row in table.rows:
            cell_values = [
                self._clean_text(cell.text)
                for cell in row.cells
            ]

            if any(cell_values):
                extracted_rows.append(
                    " | ".join(cell_values)
                )

        return "\n".join(extracted_rows)

    @staticmethod
    def _clean_text(text: str) -> str:
        return " ".join(text.split())