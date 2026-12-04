from __future__ import annotations

import json
from typing import Annotated

from fastapi import APIRouter, File, Form, HTTPException, UploadFile, status
from starlette.concurrency import run_in_threadpool

from app.core.config import get_settings
from app.schemas.face import EnrollResponse, VerifyResponse
from app.services.embedding_store import embedding_store
from app.services.errors import (
    EmbeddingNotFoundError,
    FaceNotFoundError,
    InvalidImageError,
    ModelUnavailableError,
)
from app.services.face_engine import face_engine

router = APIRouter(prefix="/api/v1/face", tags=["face"])

MAX_IMAGE_BYTES = 5 * 1024 * 1024  # 5 MB


async def _read_image(image: UploadFile) -> bytes:
    if image.content_type not in {"image/jpeg", "image/jpg", "image/png"}:
        raise HTTPException(
            status_code=status.HTTP_415_UNSUPPORTED_MEDIA_TYPE,
            detail="Format gambar harus jpeg/jpg/png",
        )

    data = await image.read()
    if not data:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="File gambar kosong",
        )
    if len(data) > MAX_IMAGE_BYTES:
        raise HTTPException(
            status_code=status.HTTP_413_REQUEST_ENTITY_TOO_LARGE,
            detail="Ukuran gambar maksimal 5 MB",
        )

    return data


@router.post("/enroll", response_model=EnrollResponse)
async def enroll(image: Annotated[UploadFile, File(...)]) -> EnrollResponse:
    """Hasilkan embedding 512-d dari satu foto wajah karyawan."""
    data = await _read_image(image)

    try:
        embedding, quality = await run_in_threadpool(face_engine.extract_embedding, data)
    except InvalidImageError as exc:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(exc)) from exc
    except FaceNotFoundError as exc:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(exc)) from exc
    except ModelUnavailableError as exc:
        raise HTTPException(status.HTTP_503_SERVICE_UNAVAILABLE, str(exc)) from exc

    settings = get_settings()

    return EnrollResponse(
        embedding=embedding,
        dimensions=len(embedding),
        model_version=settings.face_model_name,
        quality_score=max(0.0, min(1.0, quality)),
    )


@router.post("/verify", response_model=VerifyResponse)
async def verify(
    employee_id: Annotated[int, Form(...)],
    image: Annotated[UploadFile, File(...)],
    reference_embedding: Annotated[str | None, Form()] = None,
) -> VerifyResponse:
    """Verifikasi wajah + liveness terhadap embedding referensi karyawan."""
    data = await _read_image(image)
    settings = get_settings()

    try:
        decoded = await run_in_threadpool(face_engine.decode_image, data)
        liveness = await run_in_threadpool(face_engine.liveness_score_from_image, decoded)
        embedding, _quality = await run_in_threadpool(
            face_engine.extract_embedding_from_image, decoded
        )
    except InvalidImageError as exc:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(exc)) from exc
    except FaceNotFoundError as exc:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(exc)) from exc
    except ModelUnavailableError as exc:
        raise HTTPException(status.HTTP_503_SERVICE_UNAVAILABLE, str(exc)) from exc

    if reference_embedding is not None:
        try:
            reference = [float(value) for value in json.loads(reference_embedding)]
        except (ValueError, TypeError) as exc:
            raise HTTPException(
                status.HTTP_422_UNPROCESSABLE_ENTITY,
                "reference_embedding harus berupa JSON array angka",
            ) from exc
    else:
        try:
            reference = embedding_store.latest_embedding(employee_id)
        except EmbeddingNotFoundError as exc:
            raise HTTPException(status.HTTP_404_NOT_FOUND, str(exc)) from exc

    try:
        confidence = await run_in_threadpool(
            face_engine.cosine_similarity, embedding, reference
        )
    except ValueError as exc:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(exc)) from exc

    return VerifyResponse(
        is_match=confidence >= settings.face_match_threshold,
        confidence=confidence,
        liveness_score=liveness,
        is_live=liveness >= settings.liveness_threshold,
        threshold=settings.face_match_threshold,
    )
