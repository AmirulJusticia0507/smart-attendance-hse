# VisioGuard — Smart Attendance & HSE Safety Monitoring

Monorepo untuk aplikasi absensi biometrik dan pemantauan keselamatan kerja. Laravel 13 menangani autentikasi, data HR, absensi, dan dashboard; FastAPI menyediakan layanan verifikasi wajah dan worker CCTV.

## Status implementasi

- API Laravel tersedia untuk login/logout, pengelolaan lokasi kerja dan karyawan, enrollment wajah, serta check-in/check-out dengan geofence.
- Layanan FastAPI memiliki endpoint enrollment dan verifikasi wajah. Alur ini memerlukan model InsightFace dan konfigurasi database pgvector.
- Backend webhook, dashboard pelanggaran, queue notifikasi, worker RTSP, dan bobot baseline YOLOv8n tersedia. Validasi threshold pada rekaman CCTV proyek tetap diperlukan; lihat `vision-python/models/README.md`.
- Setup Docker tersedia, tetapi keberhasilan menarik image MinIO bergantung pada akses registry dari mesin lokal.

## Struktur

```text
core-laravel/       Laravel API, dashboard, migrations, jobs
vision-python/      FastAPI, face/PPE services, RTSP worker
docker/             Dockerfiles dan konfigurasi Nginx
docs/               Overview, arsitektur, roadmap, panduan pengembangan
docker-compose.yml  Layanan development
```

## Menjalankan lokal

### Prasyarat

- Docker Engine dan Docker Compose
- Salinan model InsightFace yang kompatibel untuk verifikasi wajah
- Bobot YOLO yang kompatibel jika menjalankan deteksi APD

### Setup

1. Siapkan file environment. Jika file lokal sudah ada, pertahankan nilainya dan jangan menimpanya:

   ```bash
   cp .env.example .env
   cp core-laravel/.env.example core-laravel/.env
   cp vision-python/.env.example vision-python/.env
   ```

2. Pastikan `VISION_API_KEY` pada root `.env` sama dengan konfigurasi service Vision. Nilai contoh hanya untuk development lokal.

3. Jalankan layanan:

   ```bash
   docker compose up -d --build
   ```

4. Buat application key, jalankan migrasi dan seeder, lalu buat akun HR:

   ```bash
   docker compose exec laravel php artisan key:generate
   docker compose exec laravel php artisan migrate --seed
   docker compose exec laravel php artisan app:create-hr-user "HR Admin" hr@example.test
   ```

   Command akun HR meminta password secara interaktif dan tidak menampilkan password tersebut.

5. URL development:

   | Layanan | URL |
   | --- | --- |
   | Laravel | `http://localhost:8000` |
   | FastAPI docs | `http://localhost:8001/docs` |
   | MinIO console | `http://localhost:9001` |

## API Laravel

Semua endpoint berada di prefix `/api`. Login menghasilkan bearer token Sanctum selama 12 jam. Akun admin/HR dapat mengelola lokasi kerja, membuat karyawan, dan mendaftarkan wajah. Token karyawan memiliki kemampuan absensi.

| Method | Endpoint | Akses | Fungsi |
| --- | --- | --- | --- |
| `POST` | `/api/login` | Publik, rate limited | Login dan buat token |
| `POST` | `/api/logout` | Bearer token | Cabut token aktif |
| `GET`, `POST`, `PATCH` | `/api/work-sites` | Admin/HR | Daftar, buat, dan ubah lokasi kerja |
| `POST` | `/api/employees` | Admin/HR | Buat akun karyawan dan tetapkan lokasi |
| `POST` | `/api/employees/{employee}/face-enrollment` | Admin/HR | Daftarkan wajah melalui Vision API |
| `POST` | `/api/attendance` | Token dengan `attendance:create` | Check-in atau check-out, validasi wajah dan geofence |

Request absensi menggunakan `multipart/form-data`: `action` (`check_in` atau `check_out`), `selfie` (JPEG/PNG, maks. 5 MB), `latitude`, dan `longitude`. Setiap aksi memerlukan selfie dan verifikasi wajah. Check-in hanya dapat dilakukan sekali per hari; check-out memerlukan check-in yang belum ditutup. Foto dan koordinat check-in/out disimpan terpisah.

## API internal Vision

Laravel memanggil `POST /api/v1/face/enroll` dan `POST /api/v1/face/verify` dengan header `X-Internal-Token`. Kedua endpoint menerima gambar dan ID karyawan; embedding disimpan di PostgreSQL dengan pgvector dan tidak dikembalikan ke klien.

Webhook pelanggaran internal tersedia pada `POST /api/internal/v1/safety-violations` dan diamankan dengan token yang sama. Worker CCTV mengirim bukti ke object storage sebelum webhook dipanggil. Kredensial RTSP harus disimpan melalui environment/secret manager dan tidak ditulis ke source control.

## Dokumentasi

- [Gambaran proyek](docs/overview.md)
- [Arsitektur](docs/architecture.md)
- [Roadmap](docs/roadmap.md)
- [Panduan pengembangan](docs/development-guide.md)
- [Panduan deployment produksi](docs/production-deployment.md)
## Native iOS

Client native SwiftUI tersedia di [`ios/VisioGuard`](ios/VisioGuard). Aplikasi
menggunakan kamera, Core Location, Keychain, dan API Laravel Sanctum.

> Jangan menaruh kredensial produksi di source code. Ubah `APIConfig.baseURL`
> untuk environment yang dipakai dan gunakan HTTPS pada produksi.
