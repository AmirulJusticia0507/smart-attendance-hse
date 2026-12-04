from __future__ import annotations

import secrets
from collections.abc import AsyncIterator, Awaitable, Callable
from contextlib import asynccontextmanager

from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse
from starlette.responses import Response

from app.api.v1.face import router as face_router
from app.core.config import get_settings
from app.services.embedding_store import embedding_store


@asynccontextmanager
async def lifespan(app: FastAPI) -> AsyncIterator[None]:
    settings = get_settings()

    is_local_env = settings.app_env.lower() in {"local", "development", "testing"}
    normalized_key = settings.vision_api_key.strip().lower()
    is_placeholder_key = normalized_key in {
        "change-me",
        "changeme",
        "local-development-key",
        "secret",
        "",
    } or len(settings.vision_api_key.strip()) < 32

    if not is_local_env and is_placeholder_key:
        raise RuntimeError("VISION_API_KEY must be set to a non-placeholder value")

    embedding_store.database_url = settings.database_url
    app.state.settings = settings

    yield


app = FastAPI(
    title="VisioGuard Vision API",
    version="0.1.0",
    lifespan=lifespan,
)


@app.middleware("http")
async def require_internal_token(
    request: Request,
    call_next: Callable[[Request], Awaitable[Response]],
) -> Response:
    if request.url.path.startswith("/api/"):
        expected = request.app.state.settings.vision_api_key
        supplied = request.headers.get("X-Internal-Token", "")
        if not secrets.compare_digest(supplied, expected):
            return JSONResponse(
                status_code=401,
                content={"detail": "Invalid or missing internal token"},
            )

    return await call_next(request)


@app.get("/health", tags=["operations"])
async def health() -> dict[str, str]:
    return {"status": "ok", "service": "vision"}


@app.get("/api/v1/health", tags=["operations"])
async def authenticated_health() -> dict[str, str]:
    return {"status": "ok", "service": "vision"}


app.include_router(face_router)
