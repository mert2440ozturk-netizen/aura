import re
from dataclasses import dataclass

from app.core.config import (
    CHUNK_OVERLAP,
    CHUNK_SIZE,
)
from app.parsers.base import ParseResult
from app.processors.text_cleaner import TextCleaner


@dataclass(frozen=True)
class ChunkMetadata:
    document_id: int
    page_number: int | None
    chunk_index: int
    source: str


@dataclass(frozen=True)
class DocumentChunk:
    text: str
    metadata: ChunkMetadata


@dataclass(frozen=True)
class _TextUnit:
    text: str
    separator_before: str


class TextChunker:
    """Temizlenmiş metni paragraf ve cümleleri gözeterek böler."""

    _sentence_boundary_pattern = re.compile(
        r"(?<=[.!?])\s+"
    )

    def __init__(
        self,
        chunk_size: int = CHUNK_SIZE,
        overlap: int = CHUNK_OVERLAP,
    ) -> None:
        if chunk_size <= 0:
            raise ValueError(
                "chunk_size must be greater than zero."
            )

        if overlap < 0:
            raise ValueError(
                "overlap cannot be negative."
            )

        if overlap >= chunk_size:
            raise ValueError(
                "overlap must be smaller than chunk_size."
            )

        self.chunk_size = chunk_size
        self.overlap = overlap

    def chunk_document(
        self,
        result: ParseResult,
        document_id: int,
        source: str,
    ) -> list[DocumentChunk]:
        chunks: list[DocumentChunk] = []

        for section in result.sections:
            cleaned_text = TextCleaner.clean(
                section.text
            )

            if not cleaned_text:
                continue

            section_chunks = self.split_text(
                cleaned_text
            )

            for chunk_text in section_chunks:
                chunks.append(
                    DocumentChunk(
                        text=chunk_text,
                        metadata=ChunkMetadata(
                            document_id=document_id,
                            page_number=section.page_number,
                            chunk_index=len(chunks),
                            source=source,
                        ),
                    )
                )

        return chunks

    def split_text(
        self,
        text: str,
    ) -> list[str]:
        cleaned_text = TextCleaner.clean(text)

        if not cleaned_text:
            return []

        units = self._create_semantic_units(
            cleaned_text
        )

        return self._merge_units(units)

    def _create_semantic_units(
        self,
        text: str,
    ) -> list[_TextUnit]:
        paragraphs = [
            paragraph.strip()
            for paragraph in text.split("\n\n")
            if paragraph.strip()
        ]

        units: list[_TextUnit] = []

        for paragraph_index, paragraph in enumerate(
            paragraphs
        ):
            pieces = self._split_long_text(
                paragraph
            )

            for piece_index, piece in enumerate(pieces):
                if not units:
                    separator = ""
                elif piece_index == 0:
                    separator = "\n\n"
                else:
                    separator = " "

                units.append(
                    _TextUnit(
                        text=piece,
                        separator_before=separator,
                    )
                )

        return units

    def _split_long_text(
        self,
        text: str,
    ) -> list[str]:
        if len(text) <= self.chunk_size:
            return [text]

        sentences = [
            sentence.strip()
            for sentence in self._sentence_boundary_pattern.split(
                text
            )
            if sentence.strip()
        ]

        pieces: list[str] = []
        current_piece = ""

        for sentence in sentences:
            if len(sentence) > self.chunk_size:
                if current_piece:
                    pieces.append(current_piece)
                    current_piece = ""

                pieces.extend(
                    self._split_by_words(sentence)
                )
                continue

            candidate = (
                f"{current_piece} {sentence}".strip()
            )

            if len(candidate) <= self.chunk_size:
                current_piece = candidate
            else:
                if current_piece:
                    pieces.append(current_piece)

                current_piece = sentence

        if current_piece:
            pieces.append(current_piece)

        return pieces

    def _split_by_words(
        self,
        text: str,
    ) -> list[str]:
        words = text.split()
        pieces: list[str] = []
        current_piece = ""

        for word in words:
            if len(word) > self.chunk_size:
                if current_piece:
                    pieces.append(current_piece)
                    current_piece = ""

                pieces.extend(
                    word[index:index + self.chunk_size]
                    for index in range(
                        0,
                        len(word),
                        self.chunk_size,
                    )
                )
                continue

            candidate = (
                f"{current_piece} {word}".strip()
            )

            if len(candidate) <= self.chunk_size:
                current_piece = candidate
            else:
                if current_piece:
                    pieces.append(current_piece)

                current_piece = word

        if current_piece:
            pieces.append(current_piece)

        return pieces

    def _merge_units(
        self,
        units: list[_TextUnit],
    ) -> list[str]:
        chunks: list[str] = []
        current_chunk = ""

        for unit in units:
            candidate = self._join_text(
                current_chunk,
                unit.text,
                unit.separator_before,
            )

            if len(candidate) <= self.chunk_size:
                current_chunk = candidate
                continue

            if current_chunk:
                chunks.append(current_chunk)

            overlap_text = self._take_overlap(
                current_chunk,
                unit.text,
                unit.separator_before,
            )

            current_chunk = self._join_text(
                overlap_text,
                unit.text,
                unit.separator_before,
            )

        if current_chunk:
            chunks.append(current_chunk)

        return chunks

    def _take_overlap(
        self,
        previous_chunk: str,
        next_text: str,
        separator: str,
    ) -> str:
        if not previous_chunk or self.overlap == 0:
            return ""

        available_length = (
            self.chunk_size
            - len(next_text)
            - len(separator)
        )

        overlap_length = min(
            self.overlap,
            max(available_length, 0),
        )

        if overlap_length == 0:
            return ""

        overlap_text = previous_chunk[
            -overlap_length:
        ]

        if (
            len(previous_chunk) > overlap_length
            and not previous_chunk[
                -overlap_length - 1
            ].isspace()
        ):
            first_space_index = overlap_text.find(" ")

            if first_space_index != -1:
                overlap_text = overlap_text[
                    first_space_index + 1:
                ]

        return overlap_text.strip()

    @staticmethod
    def _join_text(
        first_text: str,
        second_text: str,
        separator: str,
    ) -> str:
        if not first_text:
            return second_text

        return (
            f"{first_text}{separator}{second_text}"
        ).strip()