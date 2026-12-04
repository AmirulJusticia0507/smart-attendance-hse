from __future__ import annotations

import io
import math
from typing import Any

import numpy as np
from PIL import Image, UnidentifiedImageError

from app.services.errors import FaceNotFoundError, InvalidImageError, ModelUnavailableError


class FaceEngine:
    """Wrapper InsightFace dengan lazy loading.

    Model hanya dimuat sekali (saat request pertama) lalu dipakai ulang,
    sehingga event loop dan startup tetap ringan ketika model belum tersedia.
    """

    def __init__(self, model_name: str = "buffalo_l") -> None:
        self.model_name = model_name
        self._app: Any | None = None

    # -- image helpers -------------------------------------------------
    @staticmethod
    def decode_image(data: bytes) -> Image.Image:
        try:
            image = Image.open(io.BytesIO(data))
            image.load()
        except (UnidentifiedImageError, OSError) as exc:
            raise InvalidImageError("File bukan gambar yang valid") from exc

        return image.convert("RGB")

    # -- model ---------------------------------------------------------
    def _ensure_model(self) -> Any:
        if self._app is not None:
            return self._app

        try:
            from insightface.app import FaceAnalysis
        except ImportError as exc:  # pragma: no cover - depends on optional extra
            raise ModelUnavailableError(
                "InsightFace belum terpasang. Jalankan `pip install -r requirements-ai.txt`."
            ) from exc

        app = FaceAnalysis(name=self.model_name, providers=["CPUExecutionProvider"])
        app.prepare(ctx_id=-1, det_size=(640, 640))
        self._app = app

        return app

    def extract_embedding(self, data: bytes) -> tuple[list[float], float]:
        """Kembalikan (embedding 512-d ternormalisasi, skor deteksi)."""
        image = self.decode_image(data)
        return self.extract_embedding_from_image(image)

    def extract_embedding_from_image(self, image: Image.Image) -> tuple[list[float], float]:
        """Ekstrak embedding dari gambar yang sudah didekode."""
        frame = np.asarray(image)[:, :, ::-1]  # RGB -> BGR untuk InsightFace

        faces = self._ensure_model().get(frame)
        if not faces:
            raise FaceNotFoundError("Wajah tidak terdeteksi pada gambar")

        face = max(
            faces,
            key=lambda item: (item.bbox[2] - item.bbox[0]) * (item.bbox[3] - item.bbox[1]),
        )
        embedding = np.asarray(face.embedding, dtype=np.float32)
        norm = float(np.linalg.norm(embedding))
        if norm == 0.0:
            raise FaceNotFoundError("Embedding wajah tidak valid")

        return (embedding / norm).tolist(), float(face.det_score)

    # -- mathematics ---------------------------------------------------
    @staticmethod
    def cosine_similarity(left: list[float], right: list[float]) -> float:
        a = np.asarray(left, dtype=np.float32)
        b = np.asarray(right, dtype=np.float32)
        if a.shape != b.shape:
            raise ValueError(f"Dimensi embedding tidak sama: {a.shape} vs {b.shape}")

        denominator = float(np.linalg.norm(a) * np.linalg.norm(b))
        if denominator == 0.0:
            return 0.0

        return float(np.clip(np.dot(a, b) / denominator, -1.0, 1.0))

    @staticmethod
    def liveness_score(data: bytes) -> float:
        """Heuristik anti-spoofing sederhana berbasis ketajaman & variasi warna.

        Catatan: ini BUKAN model anti-spoofing produksi. Ganti dengan model
        liveness khusus (mis. Silent-Face / MiniFASNet) sebelum go-live.
        """
        image = FaceEngine.decode_image(data)
        return FaceEngine.liveness_score_from_image(image)

    @staticmethod
    def liveness_score_from_image(image: Image.Image) -> float:
        """Hitung skor liveness dari gambar yang sudah didekode."""
        gray = np.asarray(image.convert("L"), dtype=np.float32)

        if gray.shape[0] < 3 or gray.shape[1] < 3:
            return 0.0

        laplacian = (
            -4.0 * gray[1:-1, 1:-1]
            + gray[:-2, 1:-1]
            + gray[2:, 1:-1]
            + gray[1:-1, :-2]
            + gray[1:-1, 2:]
        )
        sharpness = float(laplacian.var())
        rgb = np.asarray(image, dtype=np.float32)
        color_variation = float(rgb.std())

        # Petakan ke 0..1 secara monoton; angka dipilih agar foto tajam
        # dengan variasi warna wajar mendapat skor tinggi.
        sharpness_score = 1.0 - math.exp(-sharpness / 120.0)
        color_score = 1.0 - math.exp(-color_variation / 40.0)

        return float(np.clip(0.7 * sharpness_score + 0.3 * color_score, 0.0, 1.0))


face_engine = FaceEngine()
