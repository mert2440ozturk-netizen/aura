from pathlib import Path

from app.parsers.base import (
    BaseParser,
    ParsedSection,
    ParseResult,
)


class TextParser(BaseParser):
    SUPPORTED_ENCODINGS = (
        "utf-8-sig",
        "cp1254",
    )

    def parse(self, file_path: Path) -> ParseResult:
        self.validate_file(file_path)

        raw_content = file_path.read_bytes()

        if b"\x00" in raw_content:
            raise ValueError(
                "TXT dosyası geçerli bir metin dosyası değil."
            )

        decoded_text = self._decode(raw_content)

        normalized_lines = [
            " ".join(line.split())
            for line in (
                decoded_text
                .replace("\r\n", "\n")
                .replace("\r", "\n")
                .split("\n")
            )
        ]

        full_text = "\n".join(
            normalized_lines
        ).strip()

        if not full_text:
            raise ValueError(
                "TXT dosyasından herhangi bir metin çıkarılamadı."
            )

        return ParseResult(
            file_type="txt",
            sections=[
                ParsedSection(
                    text=full_text,
                    extraction_method="text",
                )
            ],
        )

    def _decode(self, content: bytes) -> str:
        for encoding in self.SUPPORTED_ENCODINGS:
            try:
                return content.decode(encoding)
            except UnicodeDecodeError:
                continue

        raise ValueError(
            "TXT dosyasının karakter kodlaması desteklenmiyor."
        )