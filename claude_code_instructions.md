# 🧠 CLAUDE.md — Konteks Proyek & Aturan Pengembangan

File ini berfungsi sebagai memori konteks utama dan aturan wajib bagi **Claude** saat membantu menulis, me-review, atau melakukan *refactoring* kode di proyek ini.

---

## 📌 Ringkasan Arsitektur
Proyek ini menggunakan pola **Hybrid Monorepo**:
- `/core-laravel`: Aplikasi monolitik modular berbasis **Laravel 13** (**PHP 8.4**), menggunakan Blade + Livewire/Alpine.js (atau Inertia Vue) untuk UI, serta Laravel Sanctum untuk API mobile.
- `/vision-python`: Microservice berbasis **FastAPI** (Python 3.12) yang menangani inferensi Computer Vision (InsightFace & YOLOv8).

---

## 📏 Standar Kode & Konvensi

### Laravel 13 (`/core-laravel`)
- **Fitur PHP 8.4 & Laravel 13:** Manfaatkan *property hooks* PHP 8.4 pada DTO/Value Objects jika relevan, serta gunakan deklarasi tipe eksplisit (*strict typing* `declare(strict_types=1);`) di setiap file PHP.
- **Arsitektur Layanan:** Gunakan **Action Pattern** atau **Service Classes** (`app/Services/VisionService.php`) untuk semua komunikasi eksternal ke API Python. Jangan menaruh `Http::post()` langsung di dalam Controller.
- **Keamanan & Middleware:** Gunakan middleware bawaan Laravel 13 `PreventRequestForgery` (pengganti `VerifyCsrfToken`) untuk proteksi rute web, dan kecualikan rute webhook internal (`/api/internal/*`) menggunakan verifikasi token header khusus (`X-Internal-Token`).
- **Queue Routing:** Gunakan `Queue::route()` di `AppServiceProvider` untuk memisahkan antrean *job* prioritas tinggi (seperti `SendSafetyViolationAlert` ke antrean `alerts`) dari antrean reguler (`default`).
- **Validasi & Penyimpanan:** Gunakan **Form Request** untuk validasi upload foto (maksimal 5MB, mime: `jpeg,jpg,png`). Semua penyimpanan file gambar absensi dan bukti pelanggaran wajib menggunakan disk `s3` (MinIO).
- **Integritas Data:** Gunakan `DB::transaction()` saat menyimpan data absensi dan memperbarui log status karyawan.

### Python (`/vision-python`)
- Gunakan **Pydantic v2** untuk semua validasi skema input/output FastAPI.
- Gunakan **Type Hints** secara ketat di seluruh fungsi Python.
- Model AI (InsightFace & YOLO) wajib di-load **sekali saja** saat aplikasi startup menggunakan FastAPI `lifespan` event, bukan di dalam setiap request endpoint.
- Gunakan `asyncio` dan non-blocking I/O untuk pemrosesan webhook agar *event loop* FastAPI tidak terhambat.

---

## ⚠️ Hal yang Harus Dihindari (Anti-Patterns)
- **JANGAN** menggunakan sintaks atau kelas *deprecated* dari Laravel 11/12 (seperti merujuk `VerifyCsrfToken` secara langsung atau memakai fitur yang dihapus di PHP 8.4).
- **JANGAN** mengirimkan file video mentah melalui HTTP POST dari Laravel ke Python.
- **JANGAN** menyimpan gambar mentah dalam format Base64 di dalam kolom database PostgreSQL. Simpan gambar di MinIO dan simpan *object path*-nya saja di database.
- **JANGAN** mematikan verifikasi SSL/TLS di lingkungan produksi.