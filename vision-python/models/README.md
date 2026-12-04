# Model Deteksi APD (PPE)

Folder ini adalah lokasi default bobot model YOLOv8 untuk deteksi Alat
Pelindung Diri. **File bobot tidak di-commit** (lihat `.gitignore`).

## Kontrak kelas

Model wajib memakai empat kelas berikut, dengan urutan `names` pada
`data.yaml` yang sama persis:

| ID | Nama kelas | Arti                          |
|----|------------|-------------------------------|
| 0  | `helmet`   | Memakai helm keselamatan      |
| 1  | `no-helmet`| Tidak memakai helm (pelanggaran) |
| 2  | `vest`     | Memakai rompi keselamatan     |
| 3  | `no-vest`  | Tidak memakai rompi (pelanggaran) |

Label dari dataset publik yang umum (`hardhat`, `safety_vest`, dst.)
dinormalisasi otomatis oleh `app/services/ppe_detector.py`, tetapi format di
atas tetap yang direkomendasikan.

## Menyiapkan bobot

1. Latih model di dataset APD (mis. *SHWD* atau dataset internal perusahaan)
   dengan Ultralytics:

   ```bash
   yolo detect train data=ppe.yaml model=yolov8n.pt epochs=100 imgsz=640
   ```

2. Ekspor ke format ringan untuk inferensi (opsional, untuk latensi rendah):

   ```bash
   yolo export model=runs/detect/train/weights/best.pt format=onnx opset=17
   # atau, di mesin ber-GPU NVIDIA:
   yolo export model=runs/detect/train/weights/best.pt format=engine half=True
   ```

3. Salin hasilnya ke folder ini, misalnya:

   ```
   vision-python/models/ppe_yolov8n.onnx
   ```

4. Arahkan environment variable ke file tersebut:

   ```env
   PPE_MODEL_PATH=models/ppe_yolov8n.onnx
   PPE_CONFIDENCE_THRESHOLD=0.35
   PPE_IOU_THRESHOLD=0.45
   PPE_IMAGE_SIZE=640
   PPE_DEVICE=cpu
   PPE_COOLDOWN_SECONDS=300
   ```

Jika `PPE_MODEL_PATH` kosong atau file tidak ada, service tetap berjalan
(face recognition tidak terpengaruh) dan hanya fitur deteksi APD yang
mengembalikan `ModelUnavailableError`.

## Catatan performa

- `yolov8n` paling cepat dan cukup untuk kamera CCTV resolusi rendah;
  gunakan `yolov8s`/`yolov8m` bila akurasi perlu ditingkatkan.
- Untuk GPU, set `PPE_DEVICE=cuda:0` dan pasang `onnxruntime-gpu` atau
  gunakan format TensorRT (`.engine`).
- Cooldown 5 menit per `track_id` diterapkan di `rtsp_worker.py` agar satu
  pelanggar tidak membanjiri antrean notifikasi.
