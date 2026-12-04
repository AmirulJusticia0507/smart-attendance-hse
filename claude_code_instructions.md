# 🧠 CLAUDE.md — Konteks Proyek & Aturan Pengembangan

File ini berfungsi sebagai memori konteks utama dan aturan wajib bagi **Claude** saat membantu menulis, me-review, atau melakukan *refactoring* kode di proyek ini.

---

## 📌 Ringkasan Arsitektur
Proyek ini menggunakan pola **Hybrid Monorepo**:
- `/core-laravel`: Aplikasi monolitik modular berbasis **Laravel 13** (**PHP 8.4**), menggunakan Blade + Livewire/Alpine.js (atau Inertia Vue) untuk UI, serta Laravel Sanctum untuk API mobile.
- `/vision-python`: Microservice berbasis **FastAPI** (Python 3.12) yang menangani inferensi Computer Vision (InsightFace & YOLOv8).

---

## 🔁 Alur Kerja Wajib Agent (WAJIB DIPATUHI)

Aturan ini bersifat **non-negotiable** dan berlaku untuk setiap agent yang bekerja di repositori ini.

### 1. Commit & Push Setiap Task Selesai
Setiap kali satu task/subtask selesai, agent **WAJIB langsung** melakukan commit dan push — **tanpa menunggu instruksi atau konfirmasi user**.

```bash
git add -A
git commit -m "<type>(<scope>): <deskripsi singkat>"
git push origin HEAD
```

- Gunakan **Conventional Commits**: `feat`, `fix`, `chore`, `refactor`, `test`, `docs`, `build`, `ci`.
- Satu commit = satu task/subtask yang koheren. Jangan menggabungkan beberapa task berbeda dalam satu commit.
- Contoh: `feat(attendance): tambah endpoint POST /api/attendance dengan geofencing`
- Jika push gagal (mis. remote menolak), selesaikan konflik/rebase lalu push ulang. **Jangan diamkan kegagalan push.**

### 2. Lanjut ke Task Berikutnya Tanpa Konfirmasi
- Setelah commit & push berhasil, agent **WAJIB langsung mengerjakan task berikutnya** pada `development_roadmap_checklist (1).md` sesuai urutan fase.
- **JANGAN** berhenti untuk bertanya "lanjut?" atau menunggu persetujuan user.
- **JANGAN** merangkum lalu berhenti selama masih ada task berikutnya yang bisa dikerjakan.

### 3. Definisi "Task Selesai"
Sebuah task baru boleh di-commit jika:
- [ ] Implementasi kode sudah lengkap dan konsisten dengan standar kode di bawah.
- [ ] Test/lint/format yang relevan lulus (Pest/PHPStan untuk Laravel, pytest/ruff/mypy untuk Python).
- [ ] Tidak ada secret (`.env`, API key, kredensial) yang ikut ter-commit.
- [ ] Checkbox task terkait di roadmap sudah diperbarui menjadi `[x]`.

### 4. Sinkronisasi Roadmap
- Update `development_roadmap_checklist (1).md`: ubah `[ ]` → `[x]` untuk task yang selesai **pada commit yang sama**.
- Jika menemukan task tambahan di luar roadmap, tambahkan sebagai item baru sebelum dikerjakan.

### 5. Penanganan Blocker
- Jika sebuah task terhalang (dependency belum ada, kredensial tidak tersedia, keputusan desain ambigu): **jangan push kode setengah jadi**.
- Catat blocker secara eksplisit (di komentar kode/TODO/issue), lalu **lanjut ke task lain yang tidak terhalang**.
- Jika seluruh task tersisa terhalang, barulah laporkan blocker ke user.

### 6. Larangan
- ❌ Commit langsung ke `main`/`master` untuk perubahan besar tanpa branch fitur (kecuali user secara eksplisit mengizinkan).
- ❌ `git commit --amend` atau `git push --force` pada commit yang sudah di-push.
- ❌ Commit file hasil build/vendor (`vendor/`, `node_modules/`, `dist/`, `__pycache__/`).
- ❌ Menunda push "nanti digabung" — setiap task harus ter-push saat itu juga.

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