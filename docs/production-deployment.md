# Deployment Produksi

Konfigurasi `docker-compose.production.yml` membangun image tanpa bind mount source, membuang port host untuk PostgreSQL, Redis, MinIO, dan Vision, serta hanya memublikasikan Nginx pada port 80/443.

## Prasyarat operator

- DNS domain diarahkan ke host deployment.
- Sertifikat TLS yang valid tersedia sebagai `fullchain.pem` dan `privkey.pem` pada direktori di host.
- Secret manager menyediakan `APP_KEY`, `DB_PASSWORD`, `MINIO_ROOT_USER`, `MINIO_ROOT_PASSWORD`, dan `VISION_API_KEY` acak minimal 32 karakter.
- `MINIO_EVIDENCE_RETENTION_DAYS` ditetapkan sesuai kebijakan retensi data dan ketentuan yang berlaku. Nilainya wajib; tidak ada masa retensi baku yang diasumsikan.
- Disk yang menyimpan volume PostgreSQL dan MinIO dienkripsi serta memiliki ruang cukup.

## Menjalankan

Sediakan variabel di environment deployment atau file env yang dikelola di luar repository, lalu validasi dan jalankan:

```bash
export COMPOSE_FILE=docker-compose.yml:docker-compose.production.yml
docker compose config --quiet
docker compose up -d --build
docker compose exec laravel php artisan migrate --force
```

Set `APP_URL` ke URL HTTPS publik dan `TLS_CERT_DIR` ke direktori sertifikat. Jangan menyimpan file sertifikat, private key, atau nilai secret di repository. Image Vision produksi memasang dependency AI; service Vision tidak dipublikasikan langsung ke host.

## Backup PostgreSQL

Jalankan backup manual atau jadwalkan `python scripts/backup-postgres.py` dengan Task Scheduler/cron menggunakan environment Compose yang sama. File custom-format masuk ke `backups/` dan dibuat dengan permission terbatas pada sistem Unix. Simpan salinan terenkripsi di lokasi terpisah dari host aplikasi, tentukan retensi menurut kebijakan organisasi, dan uji restore berkala.

Contoh cron harian:

```cron
15 2 * * * cd /srv/visioguard && COMPOSE_FILE=docker-compose.yml:docker-compose.production.yml /usr/bin/python3 scripts/backup-postgres.py
```

## Retensi bukti MinIO

`minio-init` memasang lifecycle expiration untuk seluruh object pada bucket berdasarkan `MINIO_EVIDENCE_RETENTION_DAYS`. Lifecycle menghapus object secara permanen setelah masa tersebut; tetapkan hanya setelah kebijakan retensi absensi dan bukti K3 disetujui. Lifecycle bukan pengganti backup atau versioning.

## Pengukuran `/verify`

Setelah service sehat dan model InsightFace sudah dimuat, ukur endpoint dengan selfie milik akun uji:

```bash
VISION_API_KEY="$VISION_API_KEY" python scripts/bench_verify.py --url https://visioguard.example.com --image ./private-test-selfie.jpg --employee-id 123 --requests 100 --concurrency 5
```

Skrip mengirim lima request warm-up secara default lalu melaporkan mean, p50, p95, p99, dan maksimum untuk request sukses. Simpan gambar uji secara privat dan hapus setelah pengukuran. Catat versi model, ukuran instance, concurrency, serta latency p95; checklist target 300 ms baru dapat ditutup setelah hasil pada lingkungan target memenuhi ambang tersebut.
