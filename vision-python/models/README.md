# Model Deteksi APD

Model awal yang disediakan: [`ppe-compliance-yolov8.pt`](./ppe-compliance-yolov8.pt), YOLOv8n fine-tuned untuk pemantauan APD di lokasi konstruksi/industri. Model dirilis oleh [innovativeskipper di Hugging Face](https://huggingface.co/innovativeskipper/ppe-compliance-yolov8) dengan lisensi MIT. Pertahankan atribusi sumber ini jika bobot disalin atau didistribusikan.

Set `PPE_MODEL_PATH=models/ppe-compliance-yolov8.pt`. Compose mengirim nilai ini ke container Vision; file berada di folder `models/` yang di-mount ke `/app/models/`. Untuk inferensi, build service Vision dengan dependency AI:

```bash
INSTALL_AI_DEPS=true docker compose build vision
docker compose up -d vision
```

Model sumber memiliki 10 kelas. Detector memakai kelas hardhat, no-hardhat, safety vest, dan no-safety vest; nama kelas dinormalisasi ke kontrak internal `helmet`, `no-helmet`, `vest`, dan `no-vest`. Kelas lain diabaikan oleh worker.

Model ini adalah baseline umum, bukan model yang sudah dievaluasi untuk kamera, seragam, jarak, atau kondisi pencahayaan proyek ini. Validasi rekaman CCTV setempat dan sesuaikan threshold sebelum mengandalkan alert untuk tindakan keselamatan.

Jika ingin ekspor ONNX setelah dependency AI terpasang:

```bash
docker compose exec vision yolo export model=models/ppe-compliance-yolov8.pt format=onnx opset=17
```

Arahkan `PPE_MODEL_PATH` ke hasil ekspor hanya setelah inferensi ONNX dibandingkan dengan checkpoint `.pt` pada rekaman validasi yang sama. Untuk GPU NVIDIA, ekspor TensorRT harus dilakukan pada lingkungan yang kompatibel dengan versi CUDA/TensorRT target.
