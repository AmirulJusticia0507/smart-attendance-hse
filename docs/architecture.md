# Arsitektur Sistem

Dokumen ini menjelaskan rancangan target. Layanan dan alur di dalam diagram belum diimplementasikan di repo.

Sistem ini mengadopsi arsitektur **Decoupled Microservices** di dalam jaringan internal yang terisolasi (*Docker Bridge Network*). Pemisahan ini memastikan proses komputasi berat (Computer Vision) tidak mengganggu performa transaksi web/API utama di **Laravel 13**.

---

## 1. Diagram Arsitektur Tingkat Tinggi (System Topology)

```mermaid
graph TD
    subgraph Client_Layer ["Client & Edge Devices"]
        Mobile["📱 Mobile / Web App (Karyawan)"]
        WebAdmin["💻 Dashboard HR & HSE"]
        CCTV["📹 IP Camera / CCTV (RTSP Stream)"]
    end

    subgraph Gateway_Layer ["Reverse Proxy"]
        Nginx["🌐 Nginx Gateway"]
    end

    subgraph Core_Service ["Laravel 13 Core Service (PHP 8.4)"]
        LaravelAPI["⚙️ Laravel 13 REST API & Web"]
        LaravelQueue["⏱️ Laravel Queue Worker (Queue::route)"]
    end

    subgraph AI_Service ["Python Vision Engine (Python 3.12)"]
        FastAPI["⚡ FastAPI Inference Server"]
        RTSPWorker["👁️ YOLOv8 RTSP Stream Worker"]
    end

    subgraph Data_Storage ["Data & Storage Layer"]
        Postgres[("🐘 PostgreSQL 16 + pgvector")]
        MinIO[("🪣 MinIO Object Storage")]
        Redis[("⚡ Redis Cache & Broker")]
    end

    subgraph External_Notif ["External Integrations"]
        Telegram["📲 Telegram / WhatsApp API"]
    end

    %% Connections
    Mobile -->|HTTPS / Selfie| Nginx
    WebAdmin -->|HTTPS| Nginx
    Nginx --> LaravelAPI

    LaravelAPI -->|HTTP Internal /verify| FastAPI
    LaravelAPI <--> Postgres
    LaravelAPI <--> Redis
    LaravelAPI -->|Upload Snapshot| MinIO

    CCTV -->|RTSP Video Stream| RTSPWorker
    RTSPWorker -->|Upload Evidence| MinIO
    RTSPWorker -->|Webhook POST /violations| LaravelAPI

    FastAPI -->|Read Embeddings| Postgres
    LaravelQueue -->|Send Alert| Telegram
    LaravelAPI -->|Dispatch Job| Redis
```

---

## 2. Diagram Urutan: Proses Absensi Wajah (Sequence Diagram)

```mermaid
sequenceDiagram
    autonumber
    actor Karyawan
    participant App as Mobile/Web App
    participant Laravel as Laravel 13 API
    participant MinIO as MinIO Storage
    participant Python as FastAPI (InsightFace)
    participant DB as PostgreSQL (pgvector)

    Karyawan->>App: Ambil foto selfie & kirim absen
    App->>Laravel: POST /api/attendance (foto, lat, lng)
    
    Laravel->>Laravel: Validasi radius GPS (Geofencing)
    
    Laravel->>Python: POST /api/v1/face/verify (foto, employee_id)
    activate Python
    Python->>Python: Cek Liveness (Anti-Spoofing)
    Python->>DB: Ambil vektor wajah karyawan
    DB-->>Python: Return vector(512)
    Python->>Python: Hitung Cosine Similarity
    Python-->>Laravel: Return {is_match: true, confidence: 0.89}
    deactivate Python

    alt Wajah Cocok & Asli
        Laravel->>MinIO: Simpan foto bukti absensi
        MinIO-->>Laravel: Return file_path
        Laravel->>DB: Simpan record ke tabel attendances
        Laravel-->>App: 200 OK (Absensi Berhasil)
    else Wajah Tidak Cocok / Spoof
        Laravel-->>App: 422 Unprocessable Entity (Verifikasi Gagal)
    end
```

---

## 3. Diagram Urutan: Deteksi Pelanggaran APD Real-Time

```mermaid
sequenceDiagram
    autonumber
    participant CCTV as IP Camera (RTSP)
    participant Worker as Python RTSP Worker (YOLOv8)
    participant MinIO as MinIO Storage
    participant Laravel as Laravel 13 Webhook API
    participant DB as PostgreSQL
    participant HSE as Telegram/WA Supervisor

    loop Setiap Frame Video (FPS)
        CCTV->>Worker: Stream Frame Video
        Worker->>Worker: Deteksi Objek (Person, Helmet, Vest)
        Worker->>Worker: Tracking ID (ByteTrack)
        
        opt Terdeteksi NO_HELMET >= 15 frame & tidak cooldown
            Worker->>Worker: Crop gambar pelanggar
            Worker->>MinIO: Upload bukti gambar (.jpg)
            MinIO-->>Worker: Return evidence_path
            Worker->>Laravel: POST /api/internal/v1/safety-violations
            activate Laravel
            Laravel->>DB: Simpan ke tabel safety_violations
            Laravel->>HSE: Kirim Notifikasi Peringatan + Foto
            Laravel-->>Worker: 201 Created
            deactivate Laravel
        end
    end
```
