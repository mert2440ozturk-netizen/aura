import re


class TextCleaner:
    """Parser tarafından çıkarılan ham metni standart hâle getirir."""

    _horizontal_whitespace_pattern = re.compile(r"[^\S\n]+")
    _single_line_break_pattern = re.compile(r"(?<!\n)\n(?!\n)")
    _excess_blank_lines_pattern = re.compile(r"\n{3,}")
    _hyphenated_line_break_pattern = re.compile(
        r"(?<=\w)-\n(?=\w)"
    )
    _repeated_letter_pattern = re.compile(
        r"([^\W\d_])\1{3,}",
        flags=re.UNICODE,
    )
    _repeated_punctuation_pattern = re.compile(
        r"([!?;:,])\1+"
    )
    _excess_dots_pattern = re.compile(r"\.{4,}")

    @classmethod
    def clean(cls, text: str) -> str:
        if not text:
            return ""

        cleaned_text = (
            text.replace("\r\n", "\n")
            .replace("\r", "\n")
            .replace("\u00a0", " ")
        )

        # Satır sonunda bölünmüş kelimeleri birleştirir.
        cleaned_text = cls._hyphenated_line_break_pattern.sub(
            "",
            cleaned_text,
        )

        # Tab ve gereksiz yatay boşlukları tek boşluğa indirir.
        cleaned_text = cls._horizontal_whitespace_pattern.sub(
            " ",
            cleaned_text,
        )

        # Satırların başındaki ve sonundaki boşlukları kaldırır.
        cleaned_text = re.sub(
            r" *\n *",
            "\n",
            cleaned_text,
        )

        # Üç veya daha fazla boş satırı tek paragraf aralığı yapar.
        cleaned_text = cls._excess_blank_lines_pattern.sub(
            "\n\n",
            cleaned_text,
        )

        # Paragraf sınırı olmayan bozuk satır sonlarını birleştirir.
        cleaned_text = cls._single_line_break_pattern.sub(
            " ",
            cleaned_text,
        )

        # Gereksiz tekrarlanan harf ve noktalama işaretlerini azaltır.
        cleaned_text = cls._repeated_letter_pattern.sub(
            r"\1\1",
            cleaned_text,
        )
        cleaned_text = cls._repeated_punctuation_pattern.sub(
            r"\1",
            cleaned_text,
        )

        # Geçerli üç nokta kullanımını korur.
        cleaned_text = cls._excess_dots_pattern.sub(
            "...",
            cleaned_text,
        )

        cleaned_text = re.sub(
            r" {2,}",
            " ",
            cleaned_text,
        )

        return cleaned_text.strip()