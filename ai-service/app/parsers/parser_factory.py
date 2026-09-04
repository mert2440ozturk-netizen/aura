from app.parsers.base import BaseParser
from app.parsers.docx_parser import DocxParser
from app.parsers.pdf_parser import PdfParser
from app.parsers.xlsx_parser import XlsxParser
from app.parsers.text_parser import TextParser


class UnsupportedDocumentTypeError(ValueError):
    pass


class ParserFactory:
    _PARSER_CLASSES: dict[str, type[BaseParser]] = {
        "application/pdf": PdfParser,
        "text/plain": TextParser,
        (
            "application/vnd.openxmlformats-officedocument."
            "wordprocessingml.document"
        ): DocxParser,
        (
            "application/vnd.openxmlformats-officedocument."
            "spreadsheetml.sheet"
        ): XlsxParser,
    }

    @classmethod
    def create(cls, mime_type: str) -> BaseParser:
        normalized_mime_type = (
            mime_type
            .partition(";")[0]
            .strip()
            .lower()
        )

        parser_class = cls._PARSER_CLASSES.get(
            normalized_mime_type
        )

        if parser_class is None:
            raise UnsupportedDocumentTypeError(
                f"Desteklenmeyen doküman türü: {mime_type}"
            )

        return parser_class()