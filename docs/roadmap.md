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
- [ ] **Python AI:** Siapkan model **YOLOv8** (format ONNX/TensorRT) untuk deteksi kelas `helmet`, `no-helmet`, `vest`, dan `no-vest`.
  - [x] Scaffold `vision-python/models/` (kontrak kelas + panduan ekspor) dan `PpeDetector` dengan lazy-load, ambang batas, serta penandaan pelanggaran.
  - [ ] Bobot terlatih tersedia di `vision-python/models/` lalu diset melalui `PPE_MODEL_PATH` (terblokir: dataset/bobot belum tersedia di repo).
- [x] **Python Worker:** Buat *script* `rtsp_worker.py` dengan integrasi **ByteTrack** dan mekanisme *cooldown* 5 menit per pelanggar.
- [x] **Laravel 13:** Buat endpoint webhook `POST /api/internal/v1/safety-violations` (dikecualikan dari `PreventRequestForgery` dan diamankan via internal token).
- [x] **Notifikasi:** Buat *Queue Job* di Laravel untuk mengirim foto bukti pelanggaran ke grup Telegram/WhatsApp tim HSE.
- [x] **UI:** Buat dashboard pemantauan pelanggaran K3 *real-time* beserta filter berdasarkan lokasi kamera dan tanggal.

> Deteksi APD belum dapat dijalankan end-to-end sebelum bobot model terlatih tersedia; kontrak model dan loader sudah disiapkan.

## Fase 4: Pengujian, Optimasi, & Deployment
- [ ] Tulis *Feature Test* (Pest PHP) di Laravel 13 untuk alur absensi dan webhook pelanggaran menggunakan *HTTP Mocking*.
- [ ] Tulis *Unit Test* (`pytest`) di Python untuk menguji akurasi *threshold* wajah dan penolakan foto *spoofing*.
- [ ] Lakukan *load testing* pada endpoint `/verify` untuk memastikan latensi di bawah 300ms per request.
- [ ] Siapkan konfigurasi produksi (HTTPS, backup otomatis PostgreSQL, dan *lifecycle policy* bucket MinIO).
