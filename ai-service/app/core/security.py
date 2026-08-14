from secrets import compare_digest

from fastapi import HTTPException, Security, status
from fastapi.security import APIKeyHeader

from app.core.config import INTERNAL_API_KEY


api_key_header = APIKeyHeader(    # Anahtarı HTTP header içerisinden alır.
    name="X-Internal-API-Key",    #Beklenen header adıdır.
    auto_error=False,             # Header yokken hatayı kendimiz yönetmemizi sağlar.
)


def verify_internal_api_key(
    api_key: str | None = Security(api_key_header),
) -> None:
    if api_key is None or not compare_digest( #Anahtarları güvenli şekilde karşılaştırır.
        api_key,
        INTERNAL_API_KEY,
    ):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,   # Yetkisiz isteğe 401 döndürür.
            detail="Invalid internal API key.",
        )