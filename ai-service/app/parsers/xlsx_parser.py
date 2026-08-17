from pathlib import Path
from zipfile import BadZipFile

from openpyxl import load_workbook
from openpyxl.utils.exceptions import InvalidFileException

from app.parsers.base import (
    BaseParser,
    ParsedSection,
    ParseResult,
)


class XlsxParser(BaseParser):
    def parse(self, file_path: Path) -> ParseResult:
        self.validate_file(file_path)

        sections: list[ParsedSection] = []

        try:
            workbook = load_workbook(
                filename=file_path,
                read_only=True,
                data_only=True,
            )

            try:
                for worksheet in workbook.worksheets:
                    worksheet_text = self._extract_worksheet(
                        worksheet
                    )

                    if worksheet_text:
                        sections.append(
                            ParsedSection(
                                text=worksheet_text,
                                sheet_name=worksheet.title,
                                extraction_method="text",
                            )
                        )
            finally:
                workbook.close()

        except (
            InvalidFileException,
            BadZipFile,
            ValueError,
        ) as exception:
            raise ValueError(
                "XLSX dosyası okunamadı veya geçersiz."
            ) from exception

        if not sections:
            raise ValueError(
                "XLSX dosyasından herhangi bir metin çıkarılamadı."
            )

        return ParseResult(
            file_type="xlsx",
            sections=sections,
        )

    def _extract_worksheet(self, worksheet) -> str:
        extracted_rows: list[str] = []

        for row in worksheet.iter_rows(values_only=True):
            cell_values = [
                self._format_cell(value)
                for value in row
            ]

            while cell_values and not cell_values[-1]:
                cell_values.pop()

            if any(cell_values):
                extracted_rows.append(
                    " | ".join(cell_values)
                )

        return "\n".join(extracted_rows)

    @staticmethod
    def _format_cell(value) -> str:
        if value is None:
            return ""

        return str(value).strip()