from __future__ import annotations

from pydantic import BaseModel, Field


class EnrollResponse(BaseModel):
    embedding: list[float]
    dimensions: int
    model_version: str
    quality_score: float | None = Field(default=None, ge=0.0, le=1.0)


class VerifyResponse(BaseModel):
    is_match: bool
    confidence: float = Field(ge=-1.0, le=1.0)
    liveness_score: float = Field(ge=0.0, le=1.0)
    is_live: bool
    threshold: float
