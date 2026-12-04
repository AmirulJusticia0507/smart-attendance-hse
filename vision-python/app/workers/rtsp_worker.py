from __future__ import annotations

import json
import logging
import threading
import time
from collections.abc import Collection, Iterable, Sequence
from dataclasses import dataclass
from datetime import UTC, datetime
from typing import Any

import httpx
import numpy as np

from app.core.config import Settings, get_settings
from app.services.ppe_detector import (
    VIOLATION_CLASSES,
    PpeDetector,
    normalize_label,
)

logger = logging.getLogger(__name__)

WEBHOOK_PATH = "/api/internal/v1/safety-violations"


@dataclass(frozen=True)
class CameraConfig:
    id: int
    name: str
    rtsp_url: str


@dataclass(frozen=True)
class TrackedViolation:
    track_id: str | None
    label: str
    confidence: float
    bbox: tuple[float, float, float, float]


@dataclass(frozen=True)
class ViolationEvent:
    camera_id: int
    track_id: str | None
    violation_type: str
    confidence: float
    detected_at: datetime


class CooldownTracker:
    """Batasi notifikasi agar satu pelanggar tidak memicu spam.

    Kunci biasanya berupa kombinasi `camera_id:track_id:violation_type`.
    Waktu memakai `time.monotonic()` sehingga aman terhadap perubahan jam.
    """

    def __init__(self, cooldown_seconds: int = 300) -> None:
        if cooldown_seconds < 0:
            raise ValueError("cooldown_seconds tidak boleh negatif")

        self.cooldown_seconds = cooldown_seconds
        self._last_seen: dict[str, float] = {}
        self._lock = threading.Lock()

    def is_allowed(self, key: str, *, now: float | None = None) -> bool:
        """True jika kunci boleh dinotifikasi, sekaligus mencatat waktunya."""
        current = time.monotonic() if now is None else now

        with self._lock:
            last = self._last_seen.get(key)
            if last is not None and current - last < self.cooldown_seconds:
                return False

            self._last_seen[key] = current

            return True

    def release(self, key: str) -> None:
        """Hapus catatan kunci, mis. setelah pengiriman notifikasi gagal."""
        with self._lock:
            self._last_seen.pop(key, None)

    def prune(self, *, now: float | None = None) -> int:
        """Buang kunci yang cooldown-nya sudah lewat agar memori tetap kecil."""
        current = time.monotonic() if now is None else now
        expired = [
            key for key, last in self._last_seen.items() if current - last >= self.cooldown_seconds
        ]

        with self._lock:
            for key in expired:
                self._last_seen.pop(key, None)

        return len(expired)

    def __len__(self) -> int:
        return len(self._last_seen)


def cooldown_key(camera_id: int, violation: TrackedViolation) -> str:
    return f"{camera_id}:{violation.track_id}:{violation.label}"


def iter_tracked_violations(
    result: Any,
    *,
    violation_classes: Collection[str] = VIOLATION_CLASSES,
) -> list[TrackedViolation]:
    """Ambil hanya kotak pelanggaran beserta `track_id` dari hasil Ultralytics."""
    boxes = getattr(result, "boxes", None)
    if boxes is None or len(boxes) == 0:
        return []

    names: dict[int, str] = getattr(result, "names", {}) or {}
    ids = getattr(boxes, "id", None)
    track_ids: Sequence[Any] = ids.tolist() if ids is not None else [None] * len(boxes)

    violations: list[TrackedViolation] = []

    for box, raw_track_id in zip(boxes, track_ids, strict=False):
        class_id = int(box.cls[0])
        label = normalize_label(names.get(class_id, str(class_id)))

        if label not in violation_classes:
            continue

        bbox = tuple(float(value) for value in box.xyxy[0].tolist())

        violations.append(
            TrackedViolation(
                track_id=None if raw_track_id is None else str(int(raw_track_id)),
                label=label,
                confidence=float(box.conf[0]),
                bbox=(bbox[0], bbox[1], bbox[2], bbox[3]),
            )
        )

    return violations


def load_cameras(raw_json: str | None) -> list[CameraConfig]:
    """Parse konfigurasi kamera dari environment `RTSP_CAMERAS_JSON`."""
    if not raw_json:
        return []

    try:
        payload = json.loads(raw_json)
    except json.JSONDecodeError as exc:
        raise ValueError("RTSP_CAMERAS_JSON bukan JSON yang valid") from exc

    if not isinstance(payload, list):
        raise ValueError("RTSP_CAMERAS_JSON harus berupa array objek kamera")

    cameras: list[CameraConfig] = []

    for item in payload:
        if not isinstance(item, dict):
            raise ValueError("Setiap entri kamera harus berupa objek")

        try:
            camera = CameraConfig(
                id=int(item["id"]),
                name=str(item["name"]),
                rtsp_url=str(item["rtsp_url"]),
            )
        except KeyError as exc:
            raise ValueError(f"Entri kamera kehilangan field {exc.args[0]!r}") from exc

        cameras.append(camera)

    return cameras


class ViolationNotifier:
    """Kirim bukti pelanggaran ke webhook internal Laravel."""

    def __init__(
        self,
        base_url: str,
        token: str,
        *,
        timeout: float = 10.0,
        transport: httpx.BaseTransport | None = None,
        retries: int = 1,
    ) -> None:
        self.base_url = base_url.rstrip("/")
        self.token = token
        self.timeout = timeout
        self.retries = retries
        self._client = httpx.Client(timeout=timeout, transport=transport)

    def send(self, event: ViolationEvent, image_jpeg: bytes) -> None:
        data = {
            "camera_id": str(event.camera_id),
            "track_id": event.track_id or "",
            "violation_type": event.violation_type,
            "confidence": f"{event.confidence:.4f}",
            "detected_at": event.detected_at.isoformat(),
        }
        attempts = self.retries + 1
        last_error: Exception | None = None

        for attempt in range(attempts):
            try:
                response = self._client.post(
                    f"{self.base_url}{WEBHOOK_PATH}",
                    headers={"X-Internal-Token": self.token},
                    data=data,
                    files={"evidence": ("evidence.jpg", image_jpeg, "image/jpeg")},
                )
                response.raise_for_status()

                return
            except (httpx.HTTPError, OSError) as exc:
                last_error = exc
                logger.warning(
                    "Gagal mengirim pelanggaran %s (percobaan %d/%d; %s)",
                    event.violation_type,
                    attempt + 1,
                    attempts,
                    type(exc).__name__,
                )
                if attempt + 1 < attempts:
                    time.sleep(min(2.0, 0.5 * (attempt + 1)))

        raise RuntimeError(f"Gagal mengirim pelanggaran {event.violation_type}") from last_error

    def close(self) -> None:
        self._client.close()


class RtspWorker:
    """Loop baca RTSP -> tracking ByteTrack -> deteksi APD -> webhook."""

    def __init__(
        self,
        camera: CameraConfig,
        notifier: ViolationNotifier,
        *,
        detector: PpeDetector | None = None,
        cooldown_seconds: int = 300,
        tracker: str = "bytetrack.yaml",
        jpeg_quality: int = 85,
        reconnect_seconds: int = 5,
    ) -> None:
        self.camera = camera
        self.notifier = notifier
        self.detector = detector or PpeDetector.from_settings()
        self.cooldown = CooldownTracker(cooldown_seconds)
        self.tracker = tracker
        self.jpeg_quality = jpeg_quality
        self.reconnect_seconds = reconnect_seconds
        self._stop = threading.Event()

    def stop(self) -> None:
        self._stop.set()

    def run(self) -> None:
        cv2 = _import_cv2()
        capture: Any | None = None

        try:
            while not self._stop.is_set():
                if capture is None or not capture.isOpened():
                    if capture is not None:
                        capture.release()

                    capture = cv2.VideoCapture(self.camera.rtsp_url)
                    if not capture.isOpened():
                        logger.error(
                            "Tidak dapat membuka stream kamera %s; mencoba lagi dalam %d detik",
                            self.camera.name,
                            self.reconnect_seconds,
                        )
                        capture.release()
                        capture = None
                        self._stop.wait(self.reconnect_seconds)
                        continue

                ok, frame = capture.read()

                if not ok or frame is None:
                    logger.warning(
                        "Frame kamera %s tidak terbaca; membuka ulang stream dalam %d detik",
                        self.camera.name,
                        self.reconnect_seconds,
                    )
                    capture.release()
                    capture = None
                    self._stop.wait(self.reconnect_seconds)
                    continue

                for result in self._track(frame):
                    self.handle_result(result, frame)

                self.cooldown.prune()
        finally:
            if capture is not None:
                capture.release()

    def _track(self, frame: np.ndarray) -> Iterable[Any]:
        model = self.detector.model()

        return model.track(
            source=frame,
            persist=True,
            tracker=self.tracker,
            conf=self.detector.confidence_threshold,
            iou=self.detector.iou_threshold,
            imgsz=self.detector.image_size,
            device=self.detector.device,
            verbose=False,
        )

    def handle_result(self, result: Any, frame: np.ndarray) -> list[ViolationEvent]:
        """Proses satu hasil tracking; kembalikan event yang benar-benar dikirim."""
        sent: list[ViolationEvent] = []

        for violation in iter_tracked_violations(result):
            key = cooldown_key(self.camera.id, violation)

            if not self.cooldown.is_allowed(key):
                continue

            event = ViolationEvent(
                camera_id=self.camera.id,
                track_id=violation.track_id,
                violation_type=violation.label,
                confidence=violation.confidence,
                detected_at=datetime.now(UTC),
            )

            try:
                self.notifier.send(event, self._encode_evidence(frame, violation.bbox))
            except RuntimeError:
                # Gagal kirim: izinkan percobaan pada frame berikutnya,
                # alih-alih menekan pelanggaran selama masa cooldown.
                self.cooldown.release(key)
                logger.exception("Bukti pelanggaran %s tidak terkirim", violation.label)
                continue

            sent.append(event)
            logger.info(
                "Pelanggaran %s terkirim (kamera=%s, track=%s)",
                violation.label,
                self.camera.name,
                violation.track_id,
            )

        return sent

    def _encode_evidence(
        self,
        frame: np.ndarray,
        bbox: tuple[float, float, float, float],
    ) -> bytes:
        cv2 = _import_cv2()
        crop = _crop(frame, bbox)
        ok, buffer = cv2.imencode(
            ".jpg",
            crop,
            [int(cv2.IMWRITE_JPEG_QUALITY), self.jpeg_quality],
        )

        if not ok:
            raise RuntimeError("Gagal meng-encode bukti pelanggaran menjadi JPEG")

        return buffer.tobytes()


def _crop(
    frame: np.ndarray,
    bbox: tuple[float, float, float, float],
    padding: float = 0.15,
) -> np.ndarray:
    height, width = frame.shape[:2]
    x1, y1, x2, y2 = bbox
    pad_x = (x2 - x1) * padding
    pad_y = (y2 - y1) * padding

    left = max(0, int(x1 - pad_x))
    top = max(0, int(y1 - pad_y))
    right = min(width, int(x2 + pad_x))
    bottom = min(height, int(y2 + pad_y))

    if right <= left or bottom <= top:
        return frame

    return frame[top:bottom, left:right]


def _import_cv2() -> Any:
    try:
        import cv2
    except ImportError as exc:  # pragma: no cover - depends on optional extra
        raise RuntimeError(
            "OpenCV belum terpasang. Jalankan `pip install -r requirements-ai.txt`."
        ) from exc

    return cv2


def build_worker(camera: CameraConfig, settings: Settings) -> RtspWorker:
    notifier = ViolationNotifier(
        settings.laravel_internal_url,
        settings.vision_api_key,
        timeout=settings.laravel_internal_timeout,
    )

    return RtspWorker(
        camera,
        notifier,
        cooldown_seconds=settings.ppe_cooldown_seconds,
        tracker=settings.rtsp_tracker,
        jpeg_quality=settings.rtsp_jpeg_quality,
        reconnect_seconds=settings.rtsp_reconnect_seconds,
    )


def main() -> None:
    logging.basicConfig(
        level=logging.INFO,
        format="%(asctime)s %(levelname)s %(name)s: %(message)s",
    )

    settings = get_settings()
    cameras = load_cameras(settings.rtsp_cameras_json)

    if not cameras:
        raise SystemExit(
            "Tidak ada kamera aktif. Set RTSP_CAMERAS_JSON, mis. "
            '[{"id":1,"name":"Gerbang","rtsp_url":"rtsp://host/stream"}]'
        )

    workers: list[RtspWorker] = []
    threads: list[threading.Thread] = []

    for camera in cameras:
        worker = build_worker(camera, settings)
        workers.append(worker)
        threads.append(threading.Thread(target=worker.run, name=f"camera-{camera.id}", daemon=True))

    for thread in threads:
        thread.start()

    logger.info("Worker memantau %d kamera", len(threads))

    try:
        while any(thread.is_alive() for thread in threads):
            time.sleep(1)
    except KeyboardInterrupt:
        logger.info("Menghentikan worker CCTV")
        for worker in workers:
            worker.stop()
        for thread in threads:
            thread.join(timeout=5)


if __name__ == "__main__":
    main()
