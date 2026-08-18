import re
import tempfile
import unittest
from pathlib import Path

import pymupdf

from app.parsers.base import (
    ParseResult,
    ParsedSection,
)
from app.parsers.pdf_parser import PdfParser
from app.processors import (
    TextChunker,
    TextCleaner,
)


class TextProcessingTest(unittest.TestCase):
    def test_text_cleaner_normalizes_raw_text(
        self,
    ) -> None:
        raw_text = (
            "This     is\r\n"
            "broken.\r\n\r\n\r\n"
            "Coooool!!!!"
        )

        cleaned_text = TextCleaner.clean(raw_text)

        self.assertEqual(
            cleaned_text,
            "This is broken.\n\nCool!",
        )

    def test_chunk_size_changes_chunk_count(
        self,
    ) -> None:
        sample_text = (
            "Document cleaning creates consistent text. "
            "Chunking divides the text into meaningful pieces. "
            "Metadata preserves the source and page number. "
        ) * 20

        result = ParseResult(
            file_type="pdf",
            sections=[
                ParsedSection(
                    text=sample_text,
                    page_number=1,
                )
            ],
            page_count=1,
        )

        small_chunks = TextChunker(
            chunk_size=200,
            overlap=30,
        ).chunk_document(
            result=result,
            document_id=7,
            source="tests/sample.pdf",
        )

        large_chunks = TextChunker(
            chunk_size=600,
            overlap=100,
        ).chunk_document(
            result=result,
            document_id=7,
            source="tests/sample.pdf",
        )

        self.assertGreater(
            len(small_chunks),
            len(large_chunks),
        )

        self.assertTrue(
            all(
                len(chunk.text) <= 200
                for chunk in small_chunks
            )
        )

    def test_overlap_is_preserved_between_chunks(
        self,
    ) -> None:
        text = (
            "alpha bravo charlie delta echo "
            "foxtrot golf hotel india\n\n"
            "juliet kilo lima mike november "
            "oscar papa"
        )

        chunks = TextChunker(
            chunk_size=70,
            overlap=20,
        ).split_text(text)

        self.assertGreaterEqual(
            len(chunks),
            2,
        )

        previous_chunk = chunks[0]
        next_chunk = chunks[1]

        shared_suffix_lengths = [
            length
            for length in range(5, 21)
            if next_chunk.startswith(
                previous_chunk[-length:]
            )
        ]

        self.assertTrue(
            shared_suffix_lengths,
            "Adjacent chunks do not contain overlap.",
        )

    def test_127_page_pdf_preserves_page_boundaries(
        self,
    ) -> None:
        with tempfile.TemporaryDirectory() as temp_directory:
            pdf_path = (
                Path(temp_directory)
                / "sample-127-pages.pdf"
            )

            self._create_pdf(
                pdf_path=pdf_path,
                page_count=127,
            )

            parse_result = PdfParser().parse(
                pdf_path
            )

            chunks = TextChunker(
                chunk_size=240,
                overlap=40,
            ).chunk_document(
                result=parse_result,
                document_id=127,
                source="tests/sample-127-pages.pdf",
            )

        self.assertEqual(
            parse_result.page_count,
            127,
        )

        self.assertEqual(
            {
                chunk.metadata.page_number
                for chunk in chunks
            },
            set(range(1, 128)),
        )

        self.assertEqual(
            [
                chunk.metadata.chunk_index
                for chunk in chunks
            ],
            list(range(len(chunks))),
        )

        self.assertTrue(
            all(
                len(chunk.text) <= 240
                for chunk in chunks
            )
        )

        for chunk in chunks:
            page_number = (
                chunk.metadata.page_number
            )

            markers = set(
                re.findall(
                    r"PAGE_\d{3}",
                    chunk.text,
                )
            )

            self.assertEqual(
                markers,
                {f"PAGE_{page_number:03d}"},
            )

            self.assertEqual(
                chunk.metadata.document_id,
                127,
            )

            self.assertEqual(
                chunk.metadata.source,
                "tests/sample-127-pages.pdf",
            )

    def _create_pdf(
        self,
        pdf_path: Path,
        page_count: int,
    ) -> None:
        document = pymupdf.open()

        try:
            for page_number in range(
                1,
                page_count + 1,
            ):
                page = document.new_page()

                page_marker = (
                    f"PAGE_{page_number:03d}"
                )

                page_text = "\n\n".join(
                    (
                        f"{page_marker} Paragraph "
                        f"{paragraph_number} explains "
                        "document cleaning and chunking "
                        "while preserving page boundaries "
                        "and metadata."
                    )
                    for paragraph_number in range(
                        1,
                        9,
                    )
                )

                remaining_space = page.insert_textbox(
                    pymupdf.Rect(
                        72,
                        72,
                        523,
                        770,
                    ),
                    page_text,
                    fontsize=10,
                )

                self.assertGreaterEqual(
                    remaining_space,
                    0,
                )

            document.save(pdf_path)

        finally:
            document.close()


if __name__ == "__main__":
    unittest.main(verbosity=2)