from fastapi import FastAPI

app = FastAPI(
    title="AURA AI service",
    version="1.0.0",
)

@app.get("/health")
def health_check()->dict[str, str]:
    return {
        "status": "health",
        "service": "aura ai service"
    }