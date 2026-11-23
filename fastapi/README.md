# SiPeka - FastAPI Model Server

Backend Machine Learning Service untuk Unit Penanganan Sampah Badan Air (UPK BA) Wilayah DKI Jakarta.

## Penanggung Jawab
- **Dandi** (Model ML & Deploy FastAPI)
- **Arya** (Cleaning Data & FastAPI Support)
- **Prima** (Project Manager)
- **Radith** (Frontend Dashboard Web & Database SQL)

## Model Terintegrasi (`.pkl` & `.h5`)

Model terlatih aktif sudah terpasang di folder `fastapi/models/`:
- `active_model.pkl` — Pickle bundle bobot `LinearRegression` (`v2`) + `3.072` profil titik lokasi
- `active_model.h5` — HDF5 bundle berisi bobot, encoder, profil titik, dan forecast `974` entri PHB v3
- `active_model.joblib` & `active_model.json` — Salinan joblib dan metadata model aktif (`linearregression_v2_20261123_104848`)

Engine inferensi di [model_engine.py](model_engine.py) mendukung pembacaan langsung dari `.pkl` maupun `.h5` (via `h5py`) menggunakan NumPy tanpa dependensi PySpark/JVM.

## Cara Menjalankan FastAPI Server (Lokal)

1. Masuk ke direktori `fastapi`:
   ```powershell
   cd fastapi
   ```

2. Install dependensi Python:
   ```powershell
   pip install -r requirements.txt
   ```

3. Jalankan server Uvicorn:
   ```powershell
   uvicorn main:app --reload --port 8000
   ```

4. Akses endpoint & dokumentasi:
   - **Swagger Docs**: `http://127.0.0.1:8000/docs`
   - **Health Check**: `http://127.0.0.1:8000/api/health`
   - **Info Model**: `http://127.0.0.1:8000/api/model-info`
   - **Prediksi Harian/Mingguan/Bulanan**: `GET /api/predict/daily?wilayah=Semua&timeframe=daily&format=pkl`
   - **Ringkasan 5 Wilayah**: `GET /api/predict/summary?timeframe=daily&format=pkl`
   - **Prediksi per ID Titik**: `GET /api/predict/spot/{spot_id}?horizon=7&format=pkl`
   - **Prediksi per Nama Titik**: `GET /api/predict/titik?titik=Sungai%20Utan%20Kayu%20Jl%20Pengayoman`
   - **Inferensi Kustom**: `POST /api/predict/custom`

*(Tambahkan query `format=h5` atau `model_format: "h5"` jika ingin membaca bobot dari `active_model.h5`.)*

## CLI Bridge untuk Laravel

Jika server FastAPI tidak dijalankan, Laravel ([PredictionService.php](../app/Services/PredictionService.php)) otomatis memanggil [predict_cli.py](predict_cli.py):

```powershell
python predict_cli.py --action info --format h5
python predict_cli.py --action daily --wilayah Semua --timeframe daily
python predict_cli.py --action summary --timeframe daily
python predict_cli.py --action spot --spot-id 1 --horizon 7
```
