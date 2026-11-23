# Direktori Model Machine Learning

Model terlatih aktif SiPeka telah terpasang di folder ini:
- `active_model.pkl` (Pickle bundle model LinearRegression v2 + 3.072 profil titik)
- `active_model.h5` (HDF5 model bundle + profil titik + forecast PHB v3)
- `active_model.joblib` & `active_model.json` (metadata model aktif)
- `linearregression_v2_20261123_104848.*` (artefak berversi, metadata, dan tabel metrik)

`fastapi/model_engine.py` dan `fastapi/main.py` mendukung pembacaan langsung dari `.pkl` maupun `.h5` tanpa dependensi PySpark/JVM.
