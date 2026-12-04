from __future__ import annotations

import json

from app.services.errors import EmbeddingNotFoundError


class EmbeddingStore:
    """Akses read-only ke embedding wajah yang disimpan Laravel di PostgreSQL."""

    def __init__(self, database_url: str | None) -> None:
        self.database_url = database_url

    def _dsn(self) -> str:
        if not self.database_url:
            raise EmbeddingNotFoundError("DATABASE_URL belum dikonfigurasi")

        # SQLAlchemy-style DSN -> DSN yang dipahami psycopg.
        return self.database_url.replace("postgresql+psycopg://", "postgresql://")

    def latest_embedding(self, employee_id: int) -> list[float]:
        import psycopg

        query = (
            "SELECT embedding::text FROM employee_face_embeddings "
            "WHERE employee_id = %s AND is_active = true "
            "ORDER BY id DESC LIMIT 1"
        )

        with psycopg.connect(self._dsn()) as connection:
            with connection.cursor() as cursor:
                cursor.execute(query, (employee_id,))
                row = cursor.fetchone()

        if row is None:
            raise EmbeddingNotFoundError(
                f"Embedding aktif untuk employee_id={employee_id} tidak ditemukan"
            )

        return [float(value) for value in json.loads(row[0])]


embedding_store = EmbeddingStore(None)
