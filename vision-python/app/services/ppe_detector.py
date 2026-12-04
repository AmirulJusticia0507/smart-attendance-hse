from __future__ import annotations

from collections.abc import Collection, Iterable, Sequence
from dataclasses import dataclass
from pathlib import Path
from typing import Any

import numpy as np

from app.services.errors import ModelUnavailableError

# Kontrak kelas yang wajib dihasilkan model PPE. Urutan ini harus sama dengan
# `names` pada data.yaml saat training agar hasil inferensi konsisten.
REQUIRED_CLASSES: tuple[str, ...] = ("helmet", "no-helmet", "vest", "no-vest")
VIOLATION_CLASSES: frozenset[str] = frozenset({"no-helmet", "no-vest"})

# Variasi penamaan umum pada dataset publik dipetakan ke kontrak di atas.
_LABEL_ALIASES: dict[str, str] = {
    "hardhat": "helmet",
    "hard-hat": "helmet",
    "hard_hat": "helmet",
    "helmet": "helmet",
    "no-hardhat": "no-helmet",
    "no-hard-hat": "no-helmet",
    "no_hardhat": "no-helmet",
    "no-helmet": "no-helmet",
    "no_helmet": "no-helmet",
    "nohelmet": "no-helmet",
    "safety-vest": "vest",
    "safety_vest": "vest",
    "safetyvest": "vest",
    "vest": "vest",
    "no-safety-vest": "no-vest",
    "no_safety_vest": "no-vest",
    "no-vest": "no-vest",
    "no_vest": "no-vest",
    "novest": "no-vest",
}


def normalize_label(label: str) -> str:
    """Petakan label dataset ke kontrak kelas VisioGuard."""
    key = label.strip().lower().replace(" ", "-")

    return _LABEL_ALIASES.get(key, key)


@dataclass(frozen=True)
class PpeDetection:
    """Satu hasil deteksi APD pada sebuah frame."""

    label: str
    confidence: float
    bbox: tuple[float, float, float, float]
    is_violation: bool


def parse_detections(
    raw_detections: Iterable[tuple[str, float, Sequence[float]]],
    *,
    confidence_threshold: float,
    violation_classes: Collection[str] = VIOLATION_CLASSES,
) -> list[PpeDetection]:
    """Ubah keluaran mentah model menjadi `PpeDetection` yang tervalidasi.

    Dipisahkan dari inferensi agar logika ambang batas dan klasifikasi
    pelanggaran dapat diuji tanpa memuat model.
    """
    detections: list[PpeDetection] = []

    for raw_label, confidence, bbox in raw_detections:
        if confidence < confidence_threshold:
            continue

        label = normalize_label(raw_label)
        if len(bbox) != 4:
            raise ValueError(f"Bounding box harus 4 nilai, diterima {len(bbox)}")

        detections.append(
            PpeDetection(
                label=label,
                confidence=float(confidence),
                bbox=(float(bbox[0]), float(bbox[1]), float(bbox[2]), float(bbox[3])),
                is_violation=label in violation_classes,
            )
        )

    return detections


class PpeDetector:
    """Wrapper YOLOv8 (Ultralytics) untuk deteksi APD dengan lazy loading.

    Bobot model (`.pt`, `.onnx`, atau `.engine`) tidak ikut di-commit. Unduh
    atau latih terlebih dahulu, lalu arahkan `PPE_MODEL_PATH` ke file tersebut.
    Lihat `vision-python/models/README.md`.
    """

    def __init__(
        self,
        model_path: str | Path | None = None,
        *,
        confidence_threshold: float = 0.35,
        iou_threshold: float = 0.45,
        image_size: int = 640,
        device: str = "cpu",
        violation_classes: Collection[str] = VIOLATION_CLASSES,
    ) -> None:
        self.model_path = str(model_path) if model_path is not None else ""
        self.confidence_threshold = confidence_threshold
        self.iou_threshold = iou_threshold
        self.image_size = image_size
        self.device = device
        self.violation_classes = frozenset(violation_classes)
        self._model: Any | None = None

    @classmethod
    def from_settings(cls) -> PpeDetector:
        from app.core.config import get_settings

        settings = get_settings()

        return cls(
            settings.ppe_model_path,
            confidence_threshold=settings.ppe_confidence_threshold,
            iou_threshold=settings.ppe_iou_threshold,
            image_size=settings.ppe_image_size,
            device=settings.ppe_device,
        )

    @property
    def is_ready(self) -> bool:
        return bool(self.model_path) and Path(self.model_path).is_file()

    def model(self) -> Any:
        """Muat (sekali) dan kembalikan objek model Ultralytics."""
        return self._ensure_model()

    def _ensure_model(self) -> Any:
        if self._model is not None:
            return self._model

        if not self.model_path:
            raise ModelUnavailableError(
                "PPE_MODEL_PATH belum dikonfigurasi. Lihat vision-python/models/README.md."
            )

        if not Path(self.model_path).is_file():
            raise ModelUnavailableError(f"Bobot model PPE tidak ditemukan di '{self.model_path}'.")

        try:
            from ultralytics import YOLO
        except ImportError as exc:  # pragma: no cover - depends on optional extra
            raise ModelUnavailableError(
                "Ultralytics belum terpasang. Jalankan `pip install -r requirements-ai.txt`."
            ) from exc

        self._model = YOLO(self.model_path)

        return self._model

    def detect(self, frame: np.ndarray) -> list[PpeDetection]:
        """Deteksi APD pada frame BGR (format OpenCV) dan tandai pelanggaran."""
        model = self._ensure_model()

        results = model.predict(
            source=frame,
            conf=self.confidence_threshold,
            iou=self.iou_threshold,
            imgsz=self.image_size,
            device=self.device,
            verbose=False,
        )

        raw: list[tuple[str, float, tuple[float, float, float, float]]] = []

        for result in results:
            names: dict[int, str] = getattr(result, "names", {}) or {}
            boxes = getattr(result, "boxes", None)
            if boxes is None:
                continue

            for box in boxes:
                class_id = int(box.cls[0])
                label = names.get(class_id, str(class_id))
                confidence = float(box.conf[0])
                x1, y1, x2, y2 = (float(value) for value in box.xyxy[0].tolist())
                raw.append((label, confidence, (x1, y1, x2, y2)))

        return parse_detections(
            raw,
            confidence_threshold=self.confidence_threshold,
            violation_classes=self.violation_classes,
        )

    def detect_violations(self, frame: np.ndarray) -> list[PpeDetection]:
        return [detection for detection in self.detect(frame) if detection.is_violation]
