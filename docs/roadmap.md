# Roadmap Pengembangan

---

## Fase 1: Setup Infrastruktur & Fondasi Monorepo
- [x] Inisialisasi struktur folder monorepo (`/core-laravel`, `/vision-python`, `/docker`).
- [x] Buat `docker-compose.yml` dengan layanan: `nginx`, `laravel` (**PHP 8.4-FPM**), `vision` (Python 3.12), `postgres` (image `pgvector/pgvector:pg16`), `redis`, dan `minio`.
- [x] Instal **Laravel 13** di `/core-laravel` dan konfigurasi koneksi PostgreSQL, Redis, serta disk S3 (MinIO).
- [x] Konfigurasi `Queue::route()` di Laravel 13 untuk memisahkan antrean `alerts` (notifikasi K3) dan `default`.
- [x] Buat skeleton aplikasi **FastAPI** di `/vision-python` dengan middleware verifikasi `X-Internal-Token`.

## Fase 2: Modul Smart Attendance (Biometrik)
- [x] **Akses & HR:** Login/logout Sanctum, role admin/HR, CRUD lokasi kerja, pembuatan karyawan, dan command bootstrap akun HR.
- [x] **Enrollment HR:** Endpoint enrollment wajah yang memanggil Vision service dan menyimpan embedding aktif tanpa mengembalikan vektor ke klien.
- [x] **Check-in/out:** Validasi lokasi dan wajah, aksi eksplisit, bukti foto/koordinat terpisah, serta pencegahan duplikasi per hari.
- [x] **Database:** Buat migrasi Laravel untuk tabel `employees`, `employee_face_embeddings` (ekstensi `vector`), dan `attendances`.
- [x] **Python AI:** Implementasikan endpoint `POST /api/v1/face/enroll` menggunakan InsightFace untuk menghasilkan *512-d embedding*.
- [x] **Python AI:** Implementasikan endpoint `POST /api/v1/face/verify` dengan pengecekan *Liveness* (Anti-Spoofing) dan *Cosine Similarity*.
- [x] **Laravel 13:** Buat `VisionService.php` untuk komunikasi HTTP dengan FastAPI (termasuk *timeout* dan *retry handling*).
- [x] **Laravel 13:** Buat API endpoint `POST /api/attendance` lengkap dengan validasi geofencing (radius GPS kantor/proyek).
- [x] **UI:** Buat halaman pendaftaran wajah karyawan di dashboard admin HR.

## Fase 3: Modul Keamanan & Kepatuhan APD (Real-time CCTV)
- [x] **Database:** Buat migrasi untuk tabel `cctv_cameras` dan `safety_violations`.
- [x] **Python AI:** Siapkan baseline model **YOLOv8** untuk deteksi kelas `helmet`, `no-helmet`, `vest`, dan `no-vest`.
  - [x] Scaffold `vision-python/models/` (kontrak kelas + panduan ekspor) dan `PpeDetector` dengan lazy-load, ambang batas, serta penandaan pelanggaran.
  - [x] Bobot baseline tersedia di `vision-python/models/ppe-compliance-yolov8.pt` dan dikonfigurasi melalui `PPE_MODEL_PATH`.
- [x] **Python Worker:** Buat *script* `rtsp_worker.py` dengan integrasi **ByteTrack** dan mekanisme *cooldown* 5 menit per pelanggar.
- [x] **Laravel 13:** Buat endpoint webhook `POST /api/internal/v1/safety-violations` (dikecualikan dari `PreventRequestForgery` dan diamankan via internal token).
- [x] **Notifikasi:** Buat *Queue Job* di Laravel untuk mengirim foto bukti pelanggaran ke grup Telegram/WhatsApp tim HSE.
- [x] **UI:** Buat dashboard pemantauan pelanggaran K3 *real-time* beserta filter berdasarkan lokasi kamera dan tanggal.

> Baseline tersedia dan loader siap. Validasi pada rekaman kamera proyek serta tuning threshold tetap diperlukan sebelum penggunaan operasional.

## Fase 4: Pengujian, Optimasi, & Deployment
- [x] Tambahkan client native iOS SwiftUI untuk login, kamera selfie, Core Location, Keychain, dan check-in/check-out.
- [x] Pisahkan workspace web berdasarkan role: admin/HR, supervisor HSE, dan employee.
- [x] Tulis dan jalankan *Feature Test* PHPUnit di Laravel 13 untuk alur absensi dan webhook pelanggaran menggunakan *HTTP Mocking*.
- [x] Tulis dan jalankan *Unit Test* (`pytest`) di Python untuk menguji *threshold* wajah, penolakan input spoof sederhana, worker, dan PPE detector.
- [ ] Lakukan *load testing* pada endpoint `/verify` untuk memastikan latensi di bawah 300ms per request.
  - [x] Sediakan harness `scripts/bench_verify.py` yang melaporkan mean/p50/p95/p99/max.
  - [x] Jalankan 100 request nyata (concurrency 5, 5 warm-up) pada CPU lokal: p95 10.745,5 ms setelah inferensi dipindah ke thread pool dan gambar hanya didekode sekali.
  - [ ] Target 300 ms belum tercapai; perlu akselerator/model lebih ringan dan benchmark ulang. Pengukuran ini memakai embedding sintetis sehingga tidak mencakup lookup PostgreSQL.
- [x] Tambahkan PWA installable (manifest, service worker, dan app icon) untuk dashboard web.
- [x] Tambahkan scaffold deployment Vercel untuk Laravel stateless dan dokumentasikan service eksternal yang wajib tetap persistent.
- [x] Siapkan konfigurasi produksi HTTPS, script backup PostgreSQL, dan lifecycle policy bucket MinIO yang memakai masa retensi wajib dari operator.

> Deployment tetap membutuhkan sertifikat TLS, secrets production, jadwal backup host, dan masa retensi yang ditetapkan operator.
