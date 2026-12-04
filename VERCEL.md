# Deployment Vercel

Vercel dapat dipakai sebagai deployment edge/serverless untuk endpoint Laravel
yang stateless dan aset PWA. PostgreSQL, Redis, MinIO, worker queue, dan worker
RTSP tetap harus berjalan pada layanan terpisah; Vercel bukan host yang cocok
untuk proses panjang atau koneksi RTSP.

## Setup

1. Import repository ini ke Vercel sebagai project `core-laravel`.
2. Atur **Root Directory** ke `core-laravel` agar konfigurasi `core-laravel/vercel.json`
   dipakai dan Vercel tidak memperlakukan aplikasi Laravel sebagai situs Vite statis.
   Runtime `vercel-php@0.8.0` menyediakan PHP 8.4 yang dibutuhkan sintaks Symfony 8.
   Build mengirim aset Vite/PWA sebagai static output terpisah dan meneruskan request
   aplikasi ke `api/index.php` Laravel function.
3. Tambahkan environment variable produksi melalui Vercel dashboard atau CLI:
   `APP_KEY`, `APP_URL`, `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`,
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `VISION_API_URL`, dan
   `VISION_API_KEY`. `SESSION_DRIVER=cookie`, `SESSION_SECURE_COOKIE=true`,
   `SESSION_ENCRYPT=true`, `CACHE_STORE=array`, dan `VIEW_COMPILED_PATH=/tmp`
   sudah ditetapkan oleh
   `core-laravel/vercel.json` agar request web tidak bergantung pada storage lokal
   atau Redis untuk sesi dan cache. Log error Laravel diarahkan ke `stderr` agar
   dapat diperiksa dari Runtime Logs Vercel.
4. Arahkan `APP_URL` ke domain Vercel agar manifest dan service worker memakai
   origin yang benar.
5. Jalankan migrasi PostgreSQL dari pipeline deploy yang memiliki akses ke DB,
   bukan dari function Vercel yang menangani request.

## Batasan arsitektur

- Queue `alerts` harus diproses oleh worker Laravel/Redis di platform persistent.
- FastAPI Vision sebaiknya dideploy pada container service terpisah dengan GPU
  atau CPU yang persisten.
- `RTSP_WORKER` harus berjalan di VM/container yang dapat mempertahankan stream.
- Jangan menaruh `APP_KEY`, password database, token Telegram, atau
  `VISION_API_KEY` di repository.

Jika project sebelumnya dibuat dengan Root Directory `core-laravel` tetapi build
mencari folder `dist`, commit konfigurasi `core-laravel/vercel.json` terbaru lalu
redeploy. Untuk aplikasi internal yang memerlukan queue, PostgreSQL private network, dan
RTSP terus-menerus, deployment Docker pada VPS/Kubernetes lebih tepat daripada
menjadikan Vercel sebagai satu-satunya platform.
