from fastapi import FastAPI

from app.api.internal_documents import (
    router as internal_documents_router,
)
from app.api.internal_rag import router as internal_rag_router
from app.api.internal_websites import (
    router as internal_websites_router,
)
from app.api.internal_ai import (
    router as internal_ai_router,
)


app = FastAPI(
    title="AURA AI service",
    version="1.0.0",
)

app.include_router(internal_documents_router)
app.include_router(internal_rag_router)
app.include_router(internal_websites_router)
app.include_router(internal_ai_router)


@app.get("/health")
def health_check() -> dict[str, str]:
    return {
        "status": "health",
        "service": "aura ai service",
    }