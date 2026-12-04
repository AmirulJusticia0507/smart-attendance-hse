from __future__ import annotations

import io
import json
import math
import os

import numpy as np
import pytest
from PIL import Image

os.environ.setdefault("VISION_API_KEY", "test-key")

from fastapi.testclient import TestClient

from app.main import app
from app.services import face_engine as engine_module
from app.services.face_engine import FaceEngine

HEADERS = {"X-Internal-Token": "test-key"}


@pytest.fixture
def client() -> TestClient:
    with TestClient(app) as test_client:
        yield test_client


def _png_bytes(image: Image.Image | None = None) -> bytes:
    buffer = io.BytesIO()
    (image or Image.new("RGB", (96, 96), (210, 160, 120))).save(buffer, format="PNG")

    return buffer.getvalue()


def _unit_direction(angle_degrees: float) -> list[float]:
    angle = math.radians(angle_degrees)

    return [math.cos(angle), math.sin(angle)]


def test_cosine_similarity_identik_bernilai_satu() -> None:
    vector = [0.3, 0.4, 0.5]

    assert FaceEngine.cosine_similarity(vector, vector) == pytest.approx(1.0)


def test_cosine_similarity_ortogonal_bernilai_nol() -> None:
    assert FaceEngine.cosine_similarity([1.0, 0.0], [0.0, 1.0]) == pytest.approx(0.0)


def test_cosine_similarity_menolak_dimensi_berbeda() -> None:
    with pytest.raises(ValueError):
        FaceEngine.cosine_similarity([1.0, 0.0], [1.0, 0.0, 0.0])


@pytest.mark.parametrize(
    ("angle", "expected_match"),
    [
        (0.0, True),
        (60.0, True),  # cos 60° = 0.5 > 0.45
        (70.0, False),  # cos 70° ≈ 0.34 < 0.45
        (180.0, False),
    ],
)
def test_verify_menerapkan_ambang_batas_kemiripan(
    client: TestClient,
    monkeypatch: pytest.MonkeyPatch,
    angle: float,
    expected_match: bool,
) -> None:
    monkeypatch.setattr(
        engine_module.face_engine,
        "extract_embedding_from_image",
        lambda _image: (_unit_direction(angle), 0.95),
    )
    monkeypatch.setattr(
        engine_module.face_engine,
        "liveness_score_from_image",
        lambda _image: 0.90,
    )

    response = client.post(
        "/api/v1/face/verify",
        data={"employee_id": "1", "reference_embedding": json.dumps([1.0, 0.0])},
        files={"image": ("face.png", _png_bytes(), "image/png")},
        headers=HEADERS,
    )

    assert response.status_code == 200
    payload = response.json()
    assert payload["is_match"] is expected_match
    assert payload["threshold"] == pytest.approx(0.45)


def test_verify_menolak_foto_spoofing_yang_tidak_live(
    client: TestClient,
    monkeypatch: pytest.MonkeyPatch,
) -> None:
    monkeypatch.setattr(
        engine_module.face_engine,
        "extract_embedding_from_image",
        lambda _image: ([1.0, 0.0], 0.95),
    )
    monkeypatch.setattr(
        engine_module.face_engine,
        "liveness_score_from_image",
        lambda _image: 0.10,
    )

    response = client.post(
        "/api/v1/face/verify",
        data={"employee_id": "1", "reference_embedding": json.dumps([1.0, 0.0])},
        files={"image": ("face.png", _png_bytes(), "image/png")},
        headers=HEADERS,
    )

    assert response.status_code == 200
    payload = response.json()
    assert payload["is_match"] is True
    assert payload["is_live"] is False
    assert payload["liveness_score"] == pytest.approx(0.10)


def test_liveness_rendah_untuk_gambar_polos() -> None:
    flat = Image.new("RGB", (128, 128), (128, 128, 128))

    assert FaceEngine.liveness_score(_png_bytes(flat)) < 0.2


def test_liveness_tinggi_untuk_gambar_tajam_dan_bervariasi() -> None:
    rng = np.random.default_rng(seed=42)
    noise = rng.integers(0, 256, size=(128, 128, 3), dtype=np.uint8)
    textured = Image.fromarray(noise, mode="RGB")

    assert FaceEngine.liveness_score(_png_bytes(textured)) > 0.8
