from __future__ import annotations

import subprocess
from datetime import UTC, datetime
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
BACKUP_DIR = ROOT / "backups"


def main() -> None:
    BACKUP_DIR.mkdir(exist_ok=True)
    stamp = datetime.now(UTC).strftime("%Y%m%dT%H%M%SZ")
    target = BACKUP_DIR / f"visioguard-{stamp}.dump"
    partial = target.with_suffix(".dump.partial")
    command = [
        "docker",
        "compose",
        "exec",
        "-T",
        "postgres",
        "sh",
        "-lc",
        'pg_dump --format=custom --username="$POSTGRES_USER" "$POSTGRES_DB"',
    ]

    try:
        with partial.open("wb") as output:
            result = subprocess.run(command, cwd=ROOT, stdout=output, check=False)

        if result.returncode != 0:
            raise RuntimeError("pg_dump gagal; backup parsial dibuang")

        partial.chmod(0o600)
        partial.replace(target)
    except BaseException:
        partial.unlink(missing_ok=True)
        raise

    print(f"Backup PostgreSQL selesai: {target.relative_to(ROOT)}")


if __name__ == "__main__":
    main()
