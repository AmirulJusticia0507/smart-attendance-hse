from __future__ import annotations

import pytest

from app.scripts import ensure_bucket


class FakeS3Client:
    def __init__(self) -> None:
        self.lifecycle: dict[str, object] | None = None

    def head_bucket(self, *, Bucket: str) -> None:
        assert Bucket == "test-bucket"

    def put_bucket_lifecycle_configuration(
        self,
        *,
        Bucket: str,
        LifecycleConfiguration: dict[str, object],
    ) -> None:
        assert Bucket == "test-bucket"
        self.lifecycle = LifecycleConfiguration


def test_menerapkan_lifecycle_retensi_yang_dikonfigurasi(
    monkeypatch: pytest.MonkeyPatch,
) -> None:
    client = FakeS3Client()
    monkeypatch.setattr(ensure_bucket.boto3, "client", lambda *_args, **_kwargs: client)
    monkeypatch.setenv("S3_BUCKET", "test-bucket")
    monkeypatch.setenv("MINIO_EVIDENCE_RETENTION_DAYS", "90")

    ensure_bucket.main()

    assert client.lifecycle == {
        "Rules": [
            {
                "ID": "evidence-retention",
                "Status": "Enabled",
                "Filter": {"Prefix": ""},
                "Expiration": {"Days": 90},
            }
        ]
    }


def test_menolak_masa_retensi_yang_tidak_valid(monkeypatch: pytest.MonkeyPatch) -> None:
    monkeypatch.setattr(ensure_bucket.boto3, "client", lambda *_args, **_kwargs: FakeS3Client())
    monkeypatch.setenv("S3_BUCKET", "test-bucket")
    monkeypatch.setenv("MINIO_EVIDENCE_RETENTION_DAYS", "0")

    with pytest.raises(ValueError, match="bilangan bulat positif"):
        ensure_bucket.main()
