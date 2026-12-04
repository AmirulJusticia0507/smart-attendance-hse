from __future__ import annotations


class VisionError(Exception):
    """Base error untuk service Vision."""


class FaceNotFoundError(VisionError):
    """Tidak ada wajah yang terdeteksi pada gambar."""


class InvalidImageError(VisionError):
    """File yang dikirim bukan gambar yang valid."""


class ModelUnavailableError(VisionError):
    """Model AI belum terpasang / gagal dimuat."""


class EmbeddingNotFoundError(VisionError):
    """Embedding referensi untuk karyawan tidak ditemukan."""
