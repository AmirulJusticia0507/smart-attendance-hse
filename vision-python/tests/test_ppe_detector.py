from __future__ import annotations

import os
from typing import ClassVar

import numpy as np
import pytest

os.environ.setdefault("VISION_API_KEY", "test-key")

from app.services.errors import ModelUnavailableError
from app.services.ppe_detector import (
    PpeDetector,
    normalize_label,
    parse_detections,
)


class FakeBox:
    def __init__(self, class_id: int, confidence: float, bbox: list[float]) -> None:
        self.cls = np.array([class_id])
        self.conf = np.array([confidence])
        self.xyxy = np.array([bbox], dtype=float)


class FakeResult:
    names: ClassVar[dict[int, str]] = {0: "helmet", 1: "no-helmet", 2: "vest", 3: "no-vest"}

    def __init__(self, boxes: list[FakeBox]) -> None:
        self.boxes = boxes


class FakeModel:
    def __init__(self, results: list[FakeResult]) -> None:
        self.results = results
        self.calls: list[dict[str, object]] = []

    def predict(self, **kwargs: object) -> list[FakeResult]:
        self.calls.append(kwargs)

        return self.results


@pytest.mark.parametrize(
    ("raw", "expected"),
    [
        ("Hardhat", "helmet"),
        ("safety_vest", "vest"),
        ("no_hardhat", "no-helmet"),
        ("NO-VEST", "no-vest"),
        ("unknown-class", "unknown-class"),
    ],
)
def test_normalize_label_maps_dataset_aliases(raw: str, expected: str) -> None:
    assert normalize_label(raw) == expected


def test_parse_detections_menandai_kelas_pelanggaran() -> None:
    detections = parse_detections(
        [
            ("helmet", 0.91, (1, 2, 3, 4)),
            ("no-helmet", 0.88, (5, 6, 7, 8)),
            ("vest", 0.77, (9, 10, 11, 12)),
            ("no-vest", 0.66, (13, 14, 15, 16)),
        ],
        confidence_threshold=0.35,
    )

    assert [detection.is_violation for detection in detections] == [
        False,
        True,
        False,
        True,
    ]
    assert detections[1].bbox == (5.0, 6.0, 7.0, 8.0)


def test_parse_detections_membuang_skor_di_bawah_ambang() -> None:
    detections = parse_detections(
        [("no-helmet", 0.20, (0, 0, 1, 1))],
        confidence_threshold=0.35,
    )

    assert detections == []


def test_parse_detections_menolak_bbox_tidak_valid() -> None:
    with pytest.raises(ValueError):
        parse_detections(
            [("helmet", 0.9, (1, 2, 3))],
            confidence_threshold=0.35,
        )


def test_detector_mengubah_keluaran_model_menjadi_deteksi() -> None:
    detector = PpeDetector("dummy.onnx", confidence_threshold=0.5)
    detector._model = FakeModel(
        [
            FakeResult(
                [
                    FakeBox(0, 0.95, [10, 10, 50, 50]),
                    FakeBox(1, 0.80, [60, 60, 90, 90]),
                    FakeBox(3, 0.40, [0, 0, 5, 5]),
                ]
            )
        ]
    )

    detections = detector.detect(np.zeros((64, 64, 3), dtype=np.uint8))

    assert [(item.label, item.is_violation) for item in detections] == [
        ("helmet", False),
        ("no-helmet", True),
    ]


def test_detector_meneruskan_konfigurasi_inferensi() -> None:
    model = FakeModel([])
    detector = PpeDetector(
        "dummy.onnx",
        confidence_threshold=0.6,
        iou_threshold=0.5,
        image_size=320,
        device="cuda:0",
    )
    detector._model = model

    detector.detect(np.zeros((32, 32, 3), dtype=np.uint8))

    assert model.calls[0]["conf"] == 0.6
    assert model.calls[0]["iou"] == 0.5
    assert model.calls[0]["imgsz"] == 320
    assert model.calls[0]["device"] == "cuda:0"


def test_detector_gagal_jika_bobot_belum_dikonfigurasi() -> None:
    with pytest.raises(ModelUnavailableError):
        PpeDetector().detect(np.zeros((8, 8, 3), dtype=np.uint8))


def test_detector_gagal_jika_file_bobot_tidak_ada() -> None:
    with pytest.raises(ModelUnavailableError):
        PpeDetector("models/tidak-ada.onnx").detect(np.zeros((8, 8, 3), dtype=np.uint8))


def test_is_ready_mengecek_keberadaan_file(tmp_path) -> None:
    weights = tmp_path / "ppe.onnx"
    detector = PpeDetector(weights)

    assert detector.is_ready is False

    weights.write_bytes(b"not-a-real-model")

    assert detector.is_ready is True
