from __future__ import annotations

import io
import json
import os

import pytest
from PIL import Image

os.environ.setdefault("VISION_API_KEY", "test-key")

from fastapi.testclient import TestClient

from app.main import app
from app.services import face_engine as engine_module

HEADERS = {"X-Internal-Token": "test-key"}


def _png_bytes() -> bytes:
    buffer = io.BytesIO()
    Image.new("RGB", (96, 96), (210, 160, 120)).save(buffer, format="PNG")
    return buffer.getvalue()


@pytest.fixture
def client() -> TestClient:
    with TestClient(app) as test_client:
        yield test_client


def test_enroll_requires_internal_token(client: TestClient) -> None:
    response = client.post(
        "/api/v1/face/enroll",
        files={"image": ("face.png", _png_bytes(), "image/png")},
    )

    assert response.status_code == 401


def test_enroll_returns_embedding(client: TestClient, monkeypatch: pytest.MonkeyPatch) -> None:
    monkeypatch.setattr(
        engine_module.face_engine,
        "extract_embedding",
        lambda _data: ([0.5] * 512, 0.93),
    )

    response = client.post(
        "/api/v1/face/enroll",
        files={"image": ("face.png", _png_bytes(), "image/png")},
        headers=HEADERS,
    )

    assert response.status_code == 200
    payload = response.json()
    assert payload["dimensions"] == 512
    assert payload["quality_score"] == pytest.approx(0.93)


def test_verify_matches_reference_embedding(
    client: TestClient, monkeypatch: pytest.MonkeyPatch
) -> None:
    unit = [0.0] * 512
    unit[0] = 1.0

    monkeypatch.setattr(
        engine_module.face_engine,
        "extract_embedding_from_image",
        lambda _image: (unit, 0.9),
    )
    monkeypatch.setattr(
        engine_module.face_engine,
        "liveness_score_from_image",
        lambda _image: 0.88,
    )

    response = client.post(
        "/api/v1/face/verify",
        data={"employee_id": "1", "reference_embedding": json.dumps(unit)},
        files={"image": ("face.png", _png_bytes(), "image/png")},
        headers=HEADERS,
    )

    assert response.status_code == 200
    payload = response.json()
    assert payload["is_match"] is True
    assert payload["confidence"] == pytest.approx(1.0)
    assert payload["is_live"] is True


def test_verify_rejects_non_image(client: TestClient, monkeypatch: pytest.MonkeyPatch) -> None:
    response = client.post(
        "/api/v1/face/verify",
        data={"employee_id": "1"},
        files={"image": ("face.txt", b"not-an-image", "text/plain")},
        headers=HEADERS,
    )

    assert response.status_code == 415
