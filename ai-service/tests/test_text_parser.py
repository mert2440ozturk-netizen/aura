from typing import get_args
from app.schemas.document import DocumentProcessResponse
import unittest
from pathlib import Path
from tempfile import TemporaryDirectory


from app.parsers.parser_factory import ParserFactory
from app.parsers.text_parser import TextParser


class TextParserTest(unittest.TestCase):
    def test_utf8_text_file_is_parsed(self) -> None:
        with TemporaryDirectory() as directory:
            file_path = Path(directory) / "standards.txt"
            file_path.write_text(
                (
                    "İletişim sayfasında açık adres "
                    "bulunmalıdır.\n"
                    "Telefon numarası gösterilmelidir."
                ),
                encoding="utf-8-sig",
            )

            result = TextParser().parse(file_path)

            self.assertEqual("txt", result.file_type)
            self.assertEqual(1, len(result.sections))
            self.assertIn(
                "İletişim sayfasında açık adres bulunmalıdır.",
                result.full_text,
            )
            self.assertIn(
                "Telefon numarası gösterilmelidir.",
                result.full_text,
            )

    def test_cp1254_text_file_is_parsed(self) -> None:
        with TemporaryDirectory() as directory:
            file_path = Path(directory) / "turkish.txt"
            file_path.write_bytes(
                "İçerik güvenli olmalıdır.".encode("cp1254")
            )

            result = TextParser().parse(file_path)

            self.assertEqual(
                "İçerik güvenli olmalıdır.",
                result.full_text,
            )

    def test_empty_text_file_is_rejected(self) -> None:
        with TemporaryDirectory() as directory:
            file_path = Path(directory) / "empty.txt"
            file_path.write_text(
                " \n\r\n ",
                encoding="utf-8",
            )

            with self.assertRaises(ValueError):
                TextParser().parse(file_path)

    def test_binary_file_is_rejected(self) -> None:
        with TemporaryDirectory() as directory:
            file_path = Path(directory) / "binary.txt"
            file_path.write_bytes(b"text\x00binary")

            with self.assertRaises(ValueError):
                TextParser().parse(file_path)

    def test_process_response_schema_supports_txt(
        self,
    ) -> None:
        file_type_annotation = (
            DocumentProcessResponse
            .model_fields["file_type"]
            .annotation
        )

        self.assertIn(
            "txt",
            get_args(file_type_annotation),
        )

    def test_factory_supports_text_plain_mime_type(
        self,
    ) -> None:
        parser = ParserFactory.create(
            "text/plain; charset=utf-8"
        )

        self.assertIsInstance(parser, TextParser)


if __name__ == "__main__":
    unittest.main()