# SiPeka - FastAPI Model Server

Backend Machine Learning Service untuk Unit Penanganan Sampah Badan Air di Wilayah DKI Jakarta.

## 👥 Penanggung Jawab
- **Dandi** (Finalisasi Model ML & Deploy FastAPI)
- **Arya** (Cleaning Data & FastAPI Support)
- **Prima** (Project Manager)
- **Radith** (Frontend Dashboard Web & Database SQL)

## 🚀 Cara Menjalankan FastAPI Server (Lokal)

1. Masuk ke direktori `fastapi`:
   ```bash
   cd fastapi
   ```

2. Buat virtual environment (opsional tapi sangat disarankan):
   ```bash
   python -m venv venv
   # Di Windows:
   .\venv\Scripts\activate
   # Di Mac/Linux:
   source venv/bin/activate
   ```

3. Install dependensi:
   ```bash
   pip install -r requirements.txt
   ```

4. Jalankan server dengan Uvicorn:
   ```bash
   uvicorn main:app --reload --port 8000
   ```

5. Akses dokumentasi interaktif Swagger UI:
   - **Swagger Docs**: [http://127.0.0.1:8000/docs](http://127.0.0.1:8000/docs)
   - **ReDoc**: [http://127.0.0.1:8000/redoc](http://127.0.0.1:8000/redoc)
   - **Health Check**: [http://127.0.0.1:8000/api/health](http://127.0.0.1:8000/api/health)

## 🧠 Cara Dandi Memasang Model Machine Learning

1. Simpan model terlatih Dandi dengan format `.pkl` atau `.joblib`:
   ```python
   import joblib
   joblib.dump(model, "models/model_volume_sampah.pkl")
   ```
2. Taruh file `model_volume_sampah.pkl` di folder `fastapi/models/`.
3. Server `main.py` akan otomatis mendeteksi keberadaan model dan beralih dari mode simulasi ke mode inferensi model ML produksi!
