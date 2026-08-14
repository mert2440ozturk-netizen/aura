# Anahtarı işletim ortamından okur.
# Anahtar bulunamazsa uygulamanın eksik güvenlik ayarıyla çalışmasını engeller.
# Anahtarın Python koduna doğrudan yazılmasını önler.

import os


INTERNAL_API_KEY = os.getenv("INTERNAL_API_KEY")

if not INTERNAL_API_KEY:
    raise RuntimeError(
        "INTERNAL_API_KEY environment variable is not configured."
    )