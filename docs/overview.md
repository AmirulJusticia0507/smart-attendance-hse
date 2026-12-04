# Gambaran Proyek — VisioGuard

**VisioGuard** adalah platform terintegrasi berbasis microservices yang menggabungkan keandalan **Laravel 13** sebagai *Core Enterprise & HRIS System* dengan kekuatan **Python (FastAPI + Computer Vision)** untuk verifikasi kehadiran biometrik (*Face Recognition & Anti-Spoofing*) serta pemantauan kepatuhan Alat Pelindung Diri (APD) secara *real-time* melalui CCTV.

---

## 🌟 Fitur Utama

1. **Biometric Smart Attendance:**
   - Pendaftaran wajah (*Face Enrollment*) terpusat melalui dashboard HR.
   - Verifikasi absensi *selfie* dengan deteksi keaslian wajah (*Liveness Detection*) untuk mencegah kecurangan menggunakan foto/layar ponsel.
   - Validasi geofencing (GPS) dan sinkronisasi otomatis ke modul penggajian (*Payroll*).
2. **Real-Time PPE (APD) & Safety Compliance:**
   - Pemrosesan *stream* kamera CCTV (RTSP) secara langsung menggunakan **YOLOv8**.
   - Deteksi otomatis pelanggaran K3 (tidak memakai helm proyek, rompi keselamatan, atau memasuki zona terlarang).
   - Pengiriman peringatan *real-time* lengkap dengan bukti tangkapan layar ke dashboard HSE dan notifikasi Telegram/WhatsApp.

---

## 🛠️ Tech Stack

| Komponen | Teknologi | Kegunaan |
| :--- | :--- | :--- |
| **Core Backend & Web** | **Laravel 13** (**PHP 8.4**) | Manajemen user, RBAC, HRIS, API Gateway, Dashboard Admin/HSE, & Queue Routing. |
| **AI & Vision Engine** | Python 3.12, FastAPI | REST API untuk inferensi AI, pemrosesan gambar, dan *worker* stream RTSP. |
| **Computer Vision** | InsightFace, OpenCV, Ultralytics YOLOv8 | *Face embedding*, *liveness check*, dan deteksi objek APD. |
| **Database & Cache** | PostgreSQL 16 (+ `pgvector`), Redis | Penyimpanan data relasional, vektor wajah, dan *message queue*. |
| **Object Storage** | MinIO (S3 Compatible) | Penyimpanan foto bukti absensi dan *snapshot* pelanggaran CCTV. |
| **Infrastructure** | Docker, Docker Compose, Nginx | Kontainerisasi (`php:8.4-fpm`) dan orkestrasi layanan antar-service. |

---

## Local Development

Repo sudah menyediakan skeleton Laravel, FastAPI, dan konfigurasi Docker Compose. Fitur absensi dan deteksi APD masih dalam roadmap.

### Prasyarat
- Docker & Docker Compose terinstal
- NVIDIA Container Toolkit (opsional, sangat disarankan jika menggunakan GPU untuk CCTV stream)

### Langkah-langkah
1. **Clone Repositori**
   ```bash
   git clone https://github.com/organization/visioguard-system.git
   cd visioguard-system
   ```

2. **Konfigurasi Environment**
   Salin konfigurasi root dan masing-masing layanan:
   ```bash
   cp .env.example .env
   cp core-laravel/.env.example core-laravel/.env
   cp vision-python/.env.example vision-python/.env
   ```
   `VISION_API_KEY` pada root `.env` menjadi token bersama Laravel dan FastAPI. Nilai contoh hanya untuk development lokal.

3. **Jalankan Kontainer Docker (PHP 8.4 & Python 3.12)**
   ```bash
   docker compose up -d --build
   ```

4. **Migrasi Database & Seeding (Laravel 13)**
   ```bash
   docker compose exec laravel php artisan key:generate
   docker compose exec laravel php artisan migrate --seed
   ```

5. **Akses Layanan**
   - **Web Dashboard (Laravel 13):** `http://localhost:8000`
   - **AI Engine Swagger Docs (FastAPI):** `http://localhost:8001/docs`
   - **MinIO Console:** `http://localhost:9001`
