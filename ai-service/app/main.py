from fastapi import FastAPI

from app.api.internal_documents import router as internal_documents_router

app = FastAPI(
    title="AURA AI service",
    version="1.0.0",
)

app.include_router(internal_documents_router) # endpoint dosyasını ana FastAPI uygulamasına bağlar


@app.get("/health")
def health_check() -> dict[str, str]:
    return {
        "status": "health",
        "service": "aura ai service",
    }