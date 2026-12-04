# VisioGuard iOS Native App

Native iOS client berbasis SwiftUI untuk absensi biometrik. Backend Laravel tetap
menangani autentikasi Sanctum, PostgreSQL, geofencing, penyimpanan foto, dan
verifikasi wajah melalui FastAPI.

## Menjalankan

1. Buka folder `ios/VisioGuard` sebagai Swift Package atau buat iOS App target
   SwiftUI di Xcode lalu tambahkan seluruh file sumber.
2. Ubah `APIConfig.baseURL` pada `Core/APIModels.swift`.
   - Simulator: `http://127.0.0.1:8000/api` jika backend berjalan di Mac.
   - Perangkat fisik: gunakan IP LAN Mac, misalnya `http://192.168.1.20:8000/api`.
   - Produksi: gunakan HTTPS domain backend.
3. Tambahkan permission berikut pada `Info.plist`:
   - `NSCameraUsageDescription`: Kamera diperlukan untuk selfie absensi.
   - `NSLocationWhenInUseUsageDescription`: Lokasi diperlukan untuk geofence.
4. Jalankan pada perangkat iOS 17+.

Foto dikirim sebagai multipart JPEG ke `POST /api/attendance`; token Sanctum
disimpan di Keychain, bukan UserDefaults.
