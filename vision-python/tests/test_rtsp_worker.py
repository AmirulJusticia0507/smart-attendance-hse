from __future__ import annotations

import json
import os
from datetime import UTC, datetime
from typing import ClassVar

import httpx
import numpy as np
import pytest

os.environ.setdefault("VISION_API_KEY", "test-key")

from app.workers.rtsp_worker import (
    CameraConfig,
    CooldownTracker,
    RtspWorker,
    ViolationEvent,
    ViolationNotifier,
    cooldown_key,
    iter_tracked_violations,
    load_cameras,
)


class FakeBox:
    def __init__(self, class_id: int, confidence: float, bbox: list[float]) -> None:
        self.cls = np.array([class_id])
        self.conf = np.array([confidence])
        self.xyxy = np.array([bbox], dtype=float)


class FakeBoxes(list):  # type: ignore[type-arg]
    id: np.ndarray | None = None


class FakeResult:
    names: ClassVar[dict[int, str]] = {0: "helmet", 1: "no-helmet", 2: "vest", 3: "no-vest"}

    def __init__(self, boxes: FakeBoxes) -> None:
        self.boxes = boxes


class RecordingNotifier:
    def __init__(self, *, fail: bool = False) -> None:
        self.fail = fail
        self.sent: list[tuple[ViolationEvent, bytes]] = []

    def send(self, event: ViolationEvent, image_jpeg: bytes) -> None:
        if self.fail:
            raise RuntimeError("webhook gagal")
        self.sent.append((event, image_jpeg))


def make_worker(notifier: RecordingNotifier, cooldown_seconds: int = 300) -> RtspWorker:
    worker = RtspWorker(
        CameraConfig(id=7, name="Gerbang", rtsp_url="rtsp://example/stream"),
        notifier,  # type: ignore[arg-type]
        cooldown_seconds=cooldown_seconds,
    )
    worker._encode_evidence = lambda frame, bbox: b"jpeg-bytes"  # type: ignore[method-assign]

    return worker


def violation_result(
    *,
    class_id: int = 1,
    confidence: float = 0.9,
    track_id: int | None = 42,
) -> FakeResult:
    boxes = FakeBoxes([FakeBox(class_id, confidence, [1, 2, 30, 40])])
    if track_id is not None:
        boxes.id = np.array([track_id])

    return FakeResult(boxes)


def test_cooldown_menahan_notifikasi_berulang() -> None:
    cooldown = CooldownTracker(cooldown_seconds=300)

    assert cooldown.is_allowed("cam:1:no-helmet", now=100.0) is True
    assert cooldown.is_allowed("cam:1:no-helmet", now=200.0) is False
    assert cooldown.is_allowed("cam:1:no-helmet", now=399.0) is False
    assert cooldown.is_allowed("cam:1:no-helmet", now=400.0) is True


def test_cooldown_terpisah_per_kamera_dan_track() -> None:
    cooldown = CooldownTracker(cooldown_seconds=300)

    assert cooldown.is_allowed("cam-1:1:no-vest", now=10.0) is True
    assert cooldown.is_allowed("cam-1:2:no-vest", now=11.0) is True
    assert cooldown.is_allowed("cam-2:1:no-vest", now=12.0) is True


def test_cooldown_release_mengizinkan_percobaan_ulang() -> None:
    cooldown = CooldownTracker(cooldown_seconds=300)

    assert cooldown.is_allowed("kunci", now=10.0) is True
    cooldown.release("kunci")

    assert cooldown.is_allowed("kunci", now=11.0) is True


def test_cooldown_prune_membersihkan_entri_kedaluwarsa() -> None:
    cooldown = CooldownTracker(cooldown_seconds=300)

    cooldown.is_allowed("lama", now=10.0)
    cooldown.is_allowed("baru", now=300.0)

    removed = cooldown.prune(now=320.0)

    assert removed == 1
    assert len(cooldown) == 1


def test_load_cameras_membaca_json() -> None:
    cameras = load_cameras(
        json.dumps([{"id": 1, "name": "Gerbang", "rtsp_url": "rtsp://host/stream"}])
    )

    assert cameras == [
        CameraConfig(id=1, name="Gerbang", rtsp_url="rtsp://host/stream"),
    ]


def test_load_cameras_kosong_tanpa_konfigurasi() -> None:
    assert load_cameras(None) == []
    assert load_cameras("") == []


@pytest.mark.parametrize(
    "payload",
    [
        "bukan-json",
        json.dumps({"id": 1}),
        json.dumps([{"id": 1, "name": "Gerbang"}]),
    ],
)
def test_load_cameras_menolak_konfigurasi_tidak_valid(payload: str) -> None:
    with pytest.raises(ValueError):
        load_cameras(payload)


def test_iter_tracked_violations_hanya_kelas_pelanggaran() -> None:
    boxes = FakeBoxes(
        [
            FakeBox(0, 0.95, [0, 0, 10, 10]),
            FakeBox(1, 0.88, [10, 10, 20, 20]),
            FakeBox(3, 0.50, [20, 20, 30, 30]),
        ]
    )
    boxes.id = np.array([1, 2, 3])

    violations = iter_tracked_violations(FakeResult(boxes))

    assert [(item.track_id, item.label) for item in violations] == [
        ("2", "no-helmet"),
        ("3", "no-vest"),
    ]


def test_iter_tracked_violations_menangani_track_id_kosong() -> None:
    violations = iter_tracked_violations(violation_result(track_id=None))

    assert len(violations) == 1
    assert violations[0].track_id is None


def test_worker_mengirim_satu_notifikasi_per_cooldown() -> None:
    notifier = RecordingNotifier()
    worker = make_worker(notifier)
    frame = np.zeros((100, 100, 3), dtype=np.uint8)

    first = worker.handle_result(violation_result(), frame)
    second = worker.handle_result(violation_result(), frame)

    assert len(first) == 1
    assert second == []
    assert len(notifier.sent) == 1
    assert notifier.sent[0][1] == b"jpeg-bytes"

    event = notifier.sent[0][0]
    assert event.camera_id == 7
    assert event.track_id == "42"
    assert event.violation_type == "no-helmet"


def test_worker_tidak_menotifikasi_kelas_aman() -> None:
    notifier = RecordingNotifier()
    worker = make_worker(notifier)

    sent = worker.handle_result(violation_result(class_id=0), np.zeros((8, 8, 3), np.uint8))

    assert sent == []
    assert notifier.sent == []


def test_worker_mengizinkan_ulang_setelah_gagal_kirim() -> None:
    notifier = RecordingNotifier(fail=True)
    worker = make_worker(notifier)
    frame = np.zeros((100, 100, 3), dtype=np.uint8)

    worker.handle_result(violation_result(), frame)

    notifier.fail = False
    sent = worker.handle_result(violation_result(), frame)

    assert len(sent) == 1


def test_cooldown_key_menyertakan_kamera_track_dan_jenis() -> None:
    worker = make_worker(RecordingNotifier())
    violation = iter_tracked_violations(violation_result())[0]

    assert cooldown_key(worker.camera.id, violation) == "7:42:no-helmet"


def test_notifier_mengirim_multipart_dengan_token_internal() -> None:
    received: list[httpx.Request] = []

    def handler(request: httpx.Request) -> httpx.Response:
        received.append(request)

        return httpx.Response(201, json={"data": {"id": 1}})

    notifier = ViolationNotifier(
        "http://laravel.test",
        "secret",
        transport=httpx.MockTransport(handler),
    )
    event = ViolationEvent(
        camera_id=3,
        track_id="11",
        violation_type="no-vest",
        confidence=0.87,
        detected_at=datetime(2026, 12, 4, 2, 0, tzinfo=UTC),
    )

    notifier.send(event, b"jpeg")

    request = received[0]
    assert request.url.path == "/api/internal/v1/safety-violations"
    assert request.headers["X-Internal-Token"] == "secret"
    assert request.headers["Content-Type"].startswith("multipart/form-data")
    assert b'name="violation_type"' in request.content
    assert b"no-vest" in request.content
