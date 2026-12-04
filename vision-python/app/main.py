from __future__ import annotations

import secrets
from collections.abc import Awaitable, Callable
from contextlib import asynccontextmanager
from typing import AsyncIterator

from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse
from pydantic_settings import BaseSettings, SettingsConfigDict
from starlette.responses import Response


class Settings(BaseSettings):
    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        case_sensitive=False,
        extra="ignore",
    )

    vision_api_key: str
    app_env: str = "local"


@asynccontextmanager
async def lifespan(app: FastAPI) -> AsyncIterator[None]:
    settings = Settings()
    if settings.app_env.lower() not in {"local", "development", "testing"}:
        if settings.vision_api_key.strip().lower() in {"change-me", "changeme", ""}:
            raise RuntimeError("VISION_API_KEY must be set to a non-placeholder value")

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
