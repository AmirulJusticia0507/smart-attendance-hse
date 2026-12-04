# 🛡️ VisioGuard — Smart Attendance & HSE Safety Monitoring System

Platform terintegrasi berbasis **hybrid monorepo** yang menggabungkan **Laravel 13 (PHP 8.4)** sebagai *Core Enterprise & HRIS* dengan **Python 3.12 (FastAPI + Computer Vision)** untuk verifikasi kehadiran biometrik dan pemantauan kepatuhan Alat Pelindung Diri (APD) secara *real-time* dari CCTV.

> **Status: perencanaan.** Repo ini berisi dokumentasi desain. Source aplikasi, `docker-compose.yml`, dan migrasi database belum tersedia. Panduan di bawah menjelaskan rancangan target dan belum dapat dijalankan.

---

## 📚 Daftar Isi

- [Fitur Utama](#-fitur-utama)
- [Tech Stack](#-tech-stack)
- [Arsitektur](#-arsitektur)
- [Struktur Repositori](#-struktur-repositori)
- [Panduan Instalasi (Local Development)](#-panduan-instalasi-local-development)
- [Alur Proses Utama](#-alur-proses-utama)
- [Kontrak API Internal](#-kontrak-api-internal)
- [Standar Kode & Konvensi](#-standar-kode--konvensi)
- [Roadmap](#-roadmap)
- [Dokumentasi Terkait](#-dokumentasi-terkait)

---

## 🌟 Fitur Utama

### 1. Biometric Smart Attendance
- **Face Enrollment** terpusat melalui dashboard HR.
- Verifikasi absensi *selfie* dengan **Liveness Detection / Anti-Spoofing** untuk mencegah kecurangan menggunakan foto atau layar ponsel.
- **Geofencing GPS** — validasi radius lokasi kantor/proyek.
- Sinkronisasi otomatis ke modul **Payroll**.

### 2. Real-Time PPE (APD) & Safety Compliance
- Pemrosesan *stream* CCTV **RTSP** langsung menggunakan **YOLOv8**.
- Deteksi pelanggaran K3: tanpa helm proyek, tanpa rompi keselamatan, masuk zona terlarang.
- Peringatan *real-time* + bukti tangkapan layar ke dashboard HSE dan notifikasi **Telegram/WhatsApp**.

---

## 🛠️ Tech Stack

| Komponen | Teknologi | Kegunaan |
| :--- | :--- | :--- |
| **Core Backend & Web** | Laravel 13, PHP 8.4 | Manajemen user, RBAC, HRIS, API Gateway, dashboard Admin/HSE, queue routing |
| **AI & Vision Engine** | Python 3.12, FastAPI | REST API inferensi AI, pemrosesan gambar, worker stream RTSP |
| **Computer Vision** | InsightFace, OpenCV, Ultralytics YOLOv8 | Face embedding, liveness check, deteksi objek APD |
| **Database & Cache** | PostgreSQL 16 + `pgvector`, Redis | Data relasional, vektor wajah, message queue |
| **Object Storage** | MinIO (S3-compatible) | Foto bukti absensi & snapshot pelanggaran CCTV |
| **Infrastructure** | Docker, Docker Compose, Nginx | Kontainerisasi (`php:8.4-fpm`) & orkestrasi layanan |

---

## 🏗️ Arsitektur

Arsitektur **decoupled microservices** dalam jaringan internal terisolasi (*Docker bridge network*). Komputasi berat (Computer Vision) dipisahkan agar tidak mengganggu transaksi web/API utama.

```mermaid
graph TD
    subgraph Client_Layer ["Client & Edge Devices"]
        Mobile["📱 Mobile / Web App (Karyawan)"]
        WebAdmin["💻 Dashboard HR & HSE"]
        CCTV["📹 IP Camera / CCTV (RTSP)"]
    end

    subgraph Gateway_Layer ["Reverse Proxy"]
        Nginx["🌐 Nginx Gateway"]
    end

    subgraph Core_Service ["Laravel 13 Core Service (PHP 8.4)"]
        LaravelAPI["⚙️ Laravel REST API & Web"]
        LaravelQueue["⏱️ Queue Worker"]
    end

    subgraph AI_Service ["Python Vision Engine (Python 3.12)"]
        FastAPI["⚡ FastAPI Inference Server"]
        RTSPWorker["👁️ YOLOv8 RTSP Worker"]
    end

    subgraph Data_Storage ["Data & Storage Layer"]
        Postgres[("🐘 PostgreSQL 16 + pgvector")]
        MinIO[("🪣 MinIO")]
        Redis[("⚡ Redis")]
    end

    subgraph External_Notif ["External Integrations"]
        Telegram["📲 Telegram / WhatsApp API"]
    end

    Mobile -->|HTTPS / Selfie| Nginx
    WebAdmin -->|HTTPS| Nginx
    Nginx --> LaravelAPI

    LaravelAPI -->|HTTP Internal /verify| FastAPI
    LaravelAPI <--> Postgres
    LaravelAPI <--> Redis
    LaravelAPI -->|Upload Snapshot| MinIO

    CCTV -->|RTSP| RTSPWorker
    RTSPWorker -->|Upload Evidence| MinIO
    RTSPWorker -->|Webhook POST /violations| LaravelAPI

    FastAPI -->|Read Embeddings| Postgres
    LaravelQueue -->|Send Alert| Telegram
    LaravelAPI -->|Dispatch Job| Redis
```

### Prinsip Desain

1. **Pemisahan beban** — inferensi CV tidak berjalan di proses PHP.
2. **Komunikasi internal terautentikasi** — header `X-Internal-Token` pada semua panggilan Laravel ↔ Python.
3. **Object storage sebagai sumber file** — gambar disimpan di MinIO; database hanya menyimpan *object path*.
4. **Queue terpisah** — antrean `alerts` (notifikasi K3) dipisahkan dari `default` via `Queue::route()`.

---

## 📁 Struktur Repositori

```text
smart-attendance-hse/
├── core-laravel/                  # (belum ada) Aplikasi Laravel 13
├── vision-python/                 # (belum ada) Microservice FastAPI
├── docker/                        # (belum ada) Konfigurasi Nginx, PHP, dsb.
├── docker-compose.yml             # (belum ada)
├── README.md                      # Dokumen ini
├── claude_code_instructions.md    # Aturan & konteks pengembangan
├── development_roadmap_checklist (1).md
├── project_overview_setup (1).md
└── system_architecture_diagrams (1).md
```

> 📝 Nama file dokumen masih mengandung akhiran `(1)` dari hasil unduhan. Disarankan dirapikan menjadi `docs/roadmap.md`, `docs/architecture.md`, dan `docs/setup.md`.

---

## 🚀 Rancangan Setup Local Development

Langkah berikut adalah target setup setelah layanan pada Fase 1 dibuat. Perintah ini belum dapat dijalankan dari repo saat ini karena direktori aplikasi dan file konfigurasi belum tersedia.

### Prasyarat
- Docker & Docker Compose
- NVIDIA Container Toolkit — opsional, sangat disarankan untuk pemrosesan stream CCTV dengan GPU

### Langkah-langkah

1. **Clone repositori**
   ```bash
   git clone https://github.com/organization/visioguard-system.git
   cd visioguard-system
   ```

2. **Konfigurasi environment**
   ```bash
   cp core-laravel/.env.example core-laravel/.env
   cp vision-python/.env.example vision-python/.env
   ```
   Pastikan `VISION_API_KEY` bernilai **sama** di kedua file `.env` untuk autentikasi internal.

3. **Jalankan kontainer**
   ```bash
   docker-compose up -d --build
   ```

4. **Migrasi & seeding database**
   ```bash
   docker-compose exec laravel php artisan key:generate
   docker-compose exec laravel php artisan migrate --seed
   ```

5. **Akses layanan**

| Layanan (rancangan) | URL lokal yang direncanakan |
   | :--- | :--- |
   | Web Dashboard (Laravel) | http://localhost:8000 |
   | AI Engine Swagger Docs (FastAPI) | http://localhost:8001/docs |
   | MinIO Console | http://localhost:9001 |

---

## 🔄 Alur Proses Utama

### Absensi Wajah

```mermaid
sequenceDiagram
    autonumber
    actor Karyawan
    participant App as Mobile/Web App
    participant Laravel as Laravel 13 API
    participant MinIO as MinIO
    participant Python as FastAPI (InsightFace)
    participant DB as PostgreSQL (pgvector)

    Karyawan->>App: Ambil selfie & kirim absen
    App->>Laravel: POST /api/attendance (foto, lat, lng)
    Laravel->>Laravel: Validasi radius GPS (Geofencing)
    Laravel->>Python: POST /api/v1/face/verify (foto, employee_id)
    Python->>Python: Cek Liveness (Anti-Spoofing)
    Python->>DB: Ambil vektor wajah karyawan
    DB-->>Python: Return vector(512)
    Python->>Python: Hitung Cosine Similarity
    Python-->>Laravel: {is_match, confidence}
    alt Wajah cocok & asli
        Laravel->>MinIO: Simpan foto bukti absensi
        Laravel->>DB: Simpan record attendances
        Laravel-->>App: 200 OK
    else Tidak cocok / spoof
        Laravel-->>App: 422 Unprocessable Entity
    end
```

### Deteksi Pelanggaran APD

```mermaid
sequenceDiagram
    autonumber
    participant CCTV as IP Camera (RTSP)
    participant Worker as RTSP Worker (YOLOv8)
    participant MinIO as MinIO
    participant Laravel as Laravel Webhook API
    participant DB as PostgreSQL
    participant HSE as Telegram/WA Supervisor

    loop Setiap frame / batch frame
        CCTV->>Worker: Stream frame video
        Worker->>Worker: Deteksi objek (person, helmet, vest)
        Worker->>Worker: Tracking ID (ByteTrack)
        opt NO_HELMET >= 15 frame & tidak cooldown
            Worker->>MinIO: Upload bukti gambar
            Worker->>Laravel: POST /api/internal/v1/safety-violations
            Laravel->>DB: Simpan safety_violations
            Laravel->>HSE: Kirim notifikasi + foto
            Laravel-->>Worker: 201 Created
        end
    end
```

---

## 🔌 Rancangan Kontrak API

Endpoint berikut masih berupa rancangan; belum ada server yang mengimplementasikannya.

| Method | Endpoint | Arah | Auth | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/face/enroll` | Laravel → Python | `X-Internal-Token` | Menghasilkan embedding 512-d |
| `POST` | `/api/v1/face/verify` | Laravel → Python | `X-Internal-Token` | Liveness + cosine similarity |
| `POST` | `/api/attendance` | Client → Laravel | Sanctum | Absensi + geofencing |
| `POST` | `/api/internal/v1/safety-violations` | Python → Laravel | `X-Internal-Token` | Webhook pelanggaran APD |

**Aturan:**
- Rute `/api/internal/*` dikecualikan dari `PreventRequestForgery` dan diverifikasi lewat token header.
- Endpoint `/verify` ditargetkan **< 300 ms** per request.
- Jangan mengirim file video mentah Laravel → Python; gunakan gambar/frame atau object path.

---

## 📏 Standar Kode & Konvensi

### Laravel (`/core-laravel`)
- `declare(strict_types=1);` di setiap file PHP; manfaatkan fitur PHP 8.4 (mis. *property hooks*) pada DTO/Value Object.
- Gunakan **Action / Service Class** (mis. `app/Services/VisionService.php`) untuk semua komunikasi eksternal — jangan menaruh `Http::post()` di Controller.
- Gunakan middleware `PreventRequestForgery` (pengganti `VerifyCsrfToken`) untuk rute web.
- Pisahkan queue dengan `Queue::route()` di `AppServiceProvider` (`alerts` vs `default`).
- Validasi upload lewat **Form Request** (maks. 5 MB, `jpeg,jpg,png`); semua file disimpan di disk `s3` (MinIO).
- Bungkus penyimpanan absensi + update status karyawan dengan `DB::transaction()`.

### Python (`/vision-python`)
- **Pydantic v2** untuk seluruh skema input/output.
- **Type hints** ketat di semua fungsi.
- Load model AI **sekali** saat startup via `lifespan` — bukan per request.
- Gunakan `asyncio` + non-blocking I/O pada webhook.

### Anti-Pattern (Dilarang)
- ❌ Sintaks/kelas *deprecated* Laravel 11/12 atau fitur yang dihapus di PHP 8.4.
- ❌ Mengirim video mentah via HTTP POST Laravel → Python.
- ❌ Menyimpan gambar Base64 di kolom PostgreSQL — simpan di MinIO, catat path-nya.
- ❌ Mematikan verifikasi SSL/TLS di produksi.

---

## 🗺️ Roadmap

### Fase 1 — Infrastruktur & Fondasi Monorepo
- [ ] Struktur folder monorepo (`/core-laravel`, `/vision-python`, `/docker`)
- [ ] `docker-compose.yml`: `nginx`, `laravel` (PHP 8.4-FPM), `vision` (Python 3.12), `postgres` (`pgvector/pgvector:pg16`), `redis`, `minio`
- [ ] Instal Laravel 13 + konfigurasi PostgreSQL, Redis, disk S3 (MinIO)
- [ ] `Queue::route()` untuk antrean `alerts` dan `default`
- [ ] Skeleton FastAPI + middleware `X-Internal-Token`

### Fase 2 — Smart Attendance (Biometrik)
- [ ] Migrasi `employees`, `employee_face_embeddings` (kolom `vector`), `attendances`
- [ ] `POST /api/v1/face/enroll` (InsightFace, embedding 512-d)
- [ ] `POST /api/v1/face/verify` (liveness + cosine similarity)
- [ ] `VisionService.php` dengan timeout & retry
- [ ] `POST /api/attendance` + validasi geofencing
- [ ] UI pendaftaran wajah karyawan

### Fase 3 — Keamanan & Kepatuhan APD
- [ ] Migrasi `cctv_cameras`, `safety_violations`
- [ ] Model YOLOv8 (ONNX/TensorRT) untuk `helmet`, `no-helmet`, `vest`, `no-vest`
- [ ] `rtsp_worker.py` + ByteTrack + cooldown 5 menit per pelanggar
- [ ] Webhook `POST /api/internal/v1/safety-violations`
- [ ] Queue Job notifikasi Telegram/WhatsApp
- [ ] Dashboard pelanggaran K3 real-time (filter kamera & tanggal)

### Fase 4 — Pengujian, Optimasi & Deployment
- [ ] Feature test Pest PHP (absensi + webhook, dengan HTTP mocking)
- [ ] Unit test pytest (threshold wajah & penolakan spoofing)
- [ ] Load test `/verify` (target < 300 ms/request)
- [ ] Konfigurasi produksi: HTTPS, backup otomatis PostgreSQL, lifecycle policy bucket MinIO

---

## 📖 Dokumentasi Terkait

| Dokumen | Isi |
| :--- | :--- |
| [Gambaran proyek](./docs/overview.md) | Fitur, tech stack, dan rancangan setup |
| [Arsitektur](./docs/architecture.md) | Topologi sistem dan sequence diagram |
| [Roadmap](./docs/roadmap.md) | Fase pengembangan dan daftar tugas |
| [Panduan kontribusi](./docs/development-guide.md) | Konvensi dan aturan implementasi |

---

## 📝 Keputusan Desain yang Masih Terbuka

Beberapa hal yang perlu diputuskan sebelum implementasi dimulai:

1. **Kepemilikan data embedding** — arsitektur menunjukkan FastAPI membaca langsung dari PostgreSQL (`pgvector`), sementara Laravel yang mengelola migrasi. Perlu ditegaskan satu *source of truth* agar tidak terjadi duplikasi logika akses data.
2. **Kontrak face enroll** — alur enrollment sebaiknya juga melalui `VisionService` (bukan langsung dari browser ke Python), dan siapa yang menyimpan embedding perlu didokumentasikan.
3. **Ambang pelanggaran** — dokumen menyebut `>= 15 frame` sekaligus *cooldown* 5 menit; definisikan secara eksplisit (mis. 15 frame berturut-turut dalam 1 detik, atau rasio frame).
4. **Antrean notifikasi** — pastikan retry & *dead-letter* untuk pengiriman Telegram/WhatsApp agar tidak ada alert K3 yang hilang.
5. **Konsistensi versi** — validasi ketersediaan Laravel 13 / PHP 8.4 dan pin versi image Docker di `docker-compose.yml`.
6. **Keamanan** — rotasi `VISION_API_KEY`, batasi akses jaringan internal, dan tambahkan rate limiting pada endpoint publik.
