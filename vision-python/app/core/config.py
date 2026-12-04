from __future__ import annotations

from functools import lru_cache

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    """Konfigurasi service Vision, dibaca dari environment / file .env."""

    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        case_sensitive=False,
        extra="ignore",
    )

    vision_api_key: str
    app_env: str = "local"

    # Ambang batas cosine similarity untuk dianggap cocok.
    face_match_threshold: float = 0.45
    # Ambang batas skor liveness (0..1).
    liveness_threshold: float = 0.50
    face_model_name: str = "buffalo_l"

    # Deteksi APD (PPE) berbasis YOLOv8/Ultralytics.
    ppe_model_path: str | None = None
    ppe_confidence_threshold: float = 0.35
    ppe_iou_threshold: float = 0.45
    ppe_image_size: int = 640
    ppe_device: str = "cpu"
    # Jeda antar notifikasi untuk pelanggar/track yang sama.
    ppe_cooldown_seconds: int = 300

    database_url: str | None = None


@lru_cache
def get_settings() -> Settings:
    return Settings()
