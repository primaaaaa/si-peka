# SiPeka — Sistem Prediksi Volume Sampah Badan Air DKI Jakarta

Aplikasi web **SiPeka** berbasis **Laravel 13** dan **FastAPI** untuk memantau titik saluran PHB/sungai/waduk, memprediksi volume pengangkutan sampah harian (`m³`), dan mengestimasi kebutuhan armada truk serta personil UPK Badan Air di 5 wilayah DKI Jakarta.

---

## Arsitektur Sistem

```text
Browser (Blade + public/js/sipeka.js + Leaflet GIS)
        │
        ▼
Laravel 13 (DashboardController, PredictionController, PredictionService)
        ├──► HTTP -> FastAPI Server (fastapi/main.py, port 8000)
        └──► Fallback otomatis -> Python CLI Bridge (fastapi/predict_cli.py)
                                        │
                                        ▼
                        fastapi/model_engine.py (NumPy + h5py)
                        ├── fastapi/models/active_model.pkl
                        ├── fastapi/models/active_model.h5
                        └── fastapi/data/titik_phb_v3_forecast.json
```

---

## Model Machine Learning Terintegrasi

Model terlatih di `fastapi/models/` diekstrak dari pipeline **PySpark `LinearRegression` (`v2`)** agar dapat dijalankan cepat tanpa dependensi Java/PySpark saat inferensi:

- **Versi model aktif**: `linearregression_v2_20261123_104848`
- **Format tersedia**: `active_model.pkl`, `active_model.h5`, `active_model.joblib`, dan `active_model.json`
- **Cakupan profil**: `3.072` profil titik lokasi & `974` entri `dataset_titik_phb-v3.json`
- **Satuan prediksi**: meter kubik (`m³`) per hari (asumsi armada: `1 truk = 16 m³/rit`, `3 petugas/truk`)
- **Metrik evaluasi** (`active_model.json`):
  - **Validation**: `RMSE = 3,2933 m³`, `MAE = 0,9446 m³`, `R² = 0,0869`
  - **Test**: `RMSE = 3,7333 m³`, `MAE = 0,8952 m³`, `R² = 0,1587`

---

## Struktur Utama

- [app/Http/Controllers/DashboardController.php](app/Http/Controllers/DashboardController.php) — Menyajikan dashboard utama (`12` titik awal agar ringan) beserta metadata & prediksi awal model.
- [app/Http/Controllers/PredictionController.php](app/Http/Controllers/PredictionController.php) & [app/Services/PredictionService.php](app/Services/PredictionService.php) — Bridge API `/ml/*` ke FastAPI dengan caching file & fallback CLI lokal.
- [routes/web.php](routes/web.php) — Rute `/` dan grup `/ml/*` (`/ml/health`, `/ml/predict/daily`, `/ml/predict/summary`, `/ml/predict/spot/{spotId}`, `/ml/predict/titik`, `/ml/spots`).
- [resources/views/](resources/views/) & [public/js/sipeka.js](public/js/sipeka.js) — Antarmuka Ringkasan, Prediksi Armada, Titik Pantau & Kedaruratan (pagination + pencarian penuh `974` titik), Input Laporan, Rute GIS/Skematik (4 titik prioritas berprediksi ML per wilayah), dan panel Admin.
- [fastapi/main.py](fastapi/main.py), [fastapi/model_engine.py](fastapi/model_engine.py), [fastapi/predict_cli.py](fastapi/predict_cli.py) — Service inferensi FastAPI + CLI untuk `.pkl` dan `.h5`.
- [database/seeders/SpotSeeder.php](database/seeders/SpotSeeder.php) — Seeder titik saluran PHB dari `database/seeders/data/dataset_titik_phb-v3.json`.
- [tests/Feature/PredictionIntegrationTest.php](tests/Feature/PredictionIntegrationTest.php) — Feature test integrasi halaman utama dan seluruh endpoint `/ml/*`.

---

## Cara Menjalankan

### 1. Setup Laravel (Pertama Kali)

Pastikan **PHP 8.3+**, **Composer**, **Node.js**, dan **Python 3.12+** tersedia:

```powershell
composer run setup
```

*(Jika `.env` sudah ada dan ingin menjalankan Laragon di `http://si-peka.test`, pastikan `SIPEKA_ML_URL=http://127.0.0.1:8000` di `.env` jika memakai FastAPI.)*

### 2. Jalankan FastAPI ML Server (Opsional, Direkomendasikan)

```powershell
cd fastapi
pip install -r requirements.txt
uvicorn main:app --reload --port 8000
```

- Swagger UI: `http://127.0.0.1:8000/docs`
- Health Check: `http://127.0.0.1:8000/api/health`

> Jika FastAPI tidak dijalankan, Laravel otomatis menggunakan `fastapi/predict_cli.py` untuk membaca `active_model.pkl` / `active_model.h5`.

### 3. Jalankan Laravel & Pengujian

```powershell
# Jika memakai artisan serve (gunakan port berbeda dari FastAPI, mis. 8001)
php artisan serve --port=8001

# Jalankan test suite
php artisan test
```
