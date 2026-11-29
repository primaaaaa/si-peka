"""
SiPeka - FastAPI Prediction Server
Backend Machine Learning Service untuk Prediksi Volume Sampah Badan Air DKI Jakarta
Terintegrasi langsung dengan model terlatih LinearRegression v2 (.pkl & .h5).
"""

from __future__ import annotations

import json
import math
import os
import sys
from datetime import date, datetime, timedelta
from pathlib import Path
from typing import Any, Dict, List, Optional

from fastapi import FastAPI, HTTPException, Query
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, ConfigDict

from model_engine import (
    WILAYAH_LIST,
    SiPekaPortableModel,
    load_active_model,
    load_from_h5,
    load_from_pkl,
    normalisasi_nama_titik,
)

BASE_DIR = Path(__file__).resolve().parent
MODEL_DIR = BASE_DIR / "models"
DATA_DIR = BASE_DIR / "data"
PHB_V3_FORECAST_FILE = DATA_DIR / "titik_phb_v3_forecast.json"
SPOT_ALIASES_FILE = DATA_DIR / "spot_aliases.json"
ACTIVE_MODEL_JSON = MODEL_DIR / "active_model.json"

# Kapasitas asumsi armada truk konveksi/tipper (m³/rit) dan kru per armada
TRUCK_CAPACITY_M3 = 16.0
CREW_PER_TRUCK = 3

app = FastAPI(
    title="SiPeka Prediction Engine API",
    description="REST API Prediksi Volume Sampah (m³) & Estimasi Logistik Truk Badan Air DKI Jakarta berbasis model .pkl & .h5",
    version="2.0.0",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

_model_cache: dict[str, Any] = {
    "pkl": None,
    "h5": None,
    "pkl_mtime": None,
    "h5_mtime": None,
    "v3_spots_by_id": None,
    "spot_aliases_by_id": None,
}


def get_model(prefer_format: str = "pkl") -> SiPekaPortableModel:
    """Muat model aktif (.pkl atau .h5) dengan hot-reload jika file diperbarui."""
    fmt = "h5" if prefer_format.lower() == "h5" else "pkl"
    pkl_path = MODEL_DIR / "active_model.pkl"
    h5_path = MODEL_DIR / "active_model.h5"

    if fmt == "h5" and h5_path.exists():
        mtime = h5_path.stat().st_mtime
        if _model_cache["h5"] is None or _model_cache["h5_mtime"] != mtime:
            _model_cache["h5"] = load_from_h5(h5_path)
            _model_cache["h5_mtime"] = mtime
        return _model_cache["h5"]

    if pkl_path.exists():
        mtime = pkl_path.stat().st_mtime
        if _model_cache["pkl"] is None or _model_cache["pkl_mtime"] != mtime:
            _model_cache["pkl"] = load_from_pkl(pkl_path)
            _model_cache["pkl_mtime"] = mtime
        return _model_cache["pkl"]

    if h5_path.exists():
        mtime = h5_path.stat().st_mtime
        if _model_cache["h5"] is None or _model_cache["h5_mtime"] != mtime:
            _model_cache["h5"] = load_from_h5(h5_path)
            _model_cache["h5_mtime"] = mtime
        return _model_cache["h5"]

    raise HTTPException(status_code=503, detail="Model active_model.pkl / active_model.h5 tidak ditemukan di fastapi/models/.")


def get_v3_spots_by_id() -> dict[int, dict[str, Any]]:
    if _model_cache["v3_spots_by_id"] is not None:
        return _model_cache["v3_spots_by_id"]

    by_id: dict[int, dict[str, Any]] = {}
    if PHB_V3_FORECAST_FILE.exists():
        payload = json.loads(PHB_V3_FORECAST_FILE.read_text(encoding="utf-8"))
        for item in payload.get("data", []):
            if item.get("id") is not None:
                by_id[int(item["id"])] = item
    _model_cache["v3_spots_by_id"] = by_id
    return by_id


def get_spot_aliases_by_id() -> dict[int, str]:
    if _model_cache["spot_aliases_by_id"] is not None:
        return _model_cache["spot_aliases_by_id"]

    aliases_by_id: dict[int, str] = {}
    if SPOT_ALIASES_FILE.exists():
        try:
            payload = json.loads(SPOT_ALIASES_FILE.read_text(encoding="utf-8"))
            for item in payload:
                s_id = item.get("id_spot")
                feat = item.get("nama_fitur_model")
                if s_id is not None and feat and int(s_id) not in aliases_by_id:
                    aliases_by_id[int(s_id)] = feat
        except Exception as exc:
            print(f"[SiPeka ML] Peringatan saat memuat spot_aliases.json: {exc}", file=sys.stderr)
    _model_cache["spot_aliases_by_id"] = aliases_by_id
    return aliases_by_id


# Preload model saat startup agar health check & request pertama langsung siap
try:
    _startup_model = load_active_model(MODEL_DIR, prefer_format="pkl")
    _model_cache["pkl" if _startup_model.source_format == "pkl" else "h5"] = _startup_model
    print(f"[SiPeka ML] Model {_startup_model.versi_model} ({_startup_model.source_format}) dimuat: {len(_startup_model.profil_titik)} profil titik.", file=sys.stderr)
except Exception as exc:
    print(f"[SiPeka ML] Peringatan saat memuat model awal: {exc}", file=sys.stderr)


class HealthResponse(BaseModel):
    model_config = ConfigDict(protected_namespaces=())

    status: str
    timestamp: str
    ml_model_loaded: bool
    model_source: str
    model_version: str
    model_type: str
    available_formats: List[str]
    total_spots_in_model: int
    metrics: Dict[str, Any]
    version: str


class RegionPrediction(BaseModel):
    wilayah: str
    volume_rata_rata: float
    perubahan_persen: float
    kebutuhan_truk: int
    kebutuhan_petugas: int
    status_kedaruratan: str
    jumlah_titik: int
    sparkline: List[float]
    confidence_interval: Dict[str, float]
    satuan: str = "m3"


class DailySeriesItem(BaseModel):
    tanggal: str
    hari: str
    volume_aktual: Optional[float] = None
    volume_prediksi: Optional[float] = None
    batas_bawah: Optional[float] = None
    batas_atas: Optional[float] = None
    is_prediksi: bool


class CustomPredictionRequest(BaseModel):
    model_config = ConfigDict(protected_namespaces=())

    spot_id: Optional[int] = None
    titik_lokasi: Optional[str] = None
    wilayah: str = "Jakarta Pusat"
    kecamatan: Optional[str] = None
    tanggal: Optional[str] = None
    curah_hujan_mm: float = 0.0
    is_musim_hujan: Optional[bool] = None
    is_hari_libur: Optional[bool] = None
    horizon: int = 1
    model_format: str = "pkl"


@app.get("/", tags=["Info"])
def root():
    m = get_model()
    return {
        "service": "SiPeka ML Prediction Service",
        "description": "Prediksi volume sampah (m³) badan air saluran PHB DKI Jakarta",
        "docs_url": "/docs",
        "ml_status": f"Active ({m.versi_model})",
        "formats": [
            fmt for fmt in ("pkl", "h5")
            if (MODEL_DIR / f"active_model.{fmt}").exists()
        ],
    }


@app.get("/api/health", response_model=HealthResponse, tags=["Health"])
def health_check():
    m = get_model()
    formats = [
        fmt for fmt in ("pkl", "h5", "joblib")
        if (MODEL_DIR / f"active_model.{fmt}").exists()
    ]
    return {
        "status": "healthy",
        "timestamp": datetime.now().isoformat(timespec="seconds"),
        "ml_model_loaded": True,
        "model_source": f"{m.nama_model} ({m.versi_fitur}) via .{m.source_format}",
        "model_version": m.versi_model,
        "model_type": m.nama_model,
        "available_formats": formats,
        "total_spots_in_model": len(m.profil_titik),
        "metrics": {
            "validation": m.metrik_validation,
            "test": m.metrik_test,
        },
        "version": "2.0.0",
    }


@app.get("/api/model-info", tags=["Info"])
def model_info(format: str = Query("pkl", description="Format model sumber: pkl atau h5")):
    m = get_model(prefer_format=format)
    active_meta = {}
    if ACTIVE_MODEL_JSON.exists():
        active_meta = json.loads(ACTIVE_MODEL_JSON.read_text(encoding="utf-8"))
    return {
        "versi_model": m.versi_model,
        "model": m.nama_model,
        "versi_fitur": m.versi_fitur,
        "format_aktif": m.source_format,
        "exported_at": m.exported_at,
        "pkl_tersedia": (MODEL_DIR / "active_model.pkl").exists(),
        "h5_tersedia": (MODEL_DIR / "active_model.h5").exists(),
        "jumlah_profil_titik": len(m.profil_titik),
        "jumlah_titik_v3": len(get_v3_spots_by_id()),
        "fitur_numerik": m.fitur_numerik,
        "kolom_kategorik": m.kolom_kategorik,
        "metrik_validation": m.metrik_validation,
        "metrik_test": m.metrik_test,
        "skema_split": active_meta.get("skema_split", {}),
    }


@app.get("/api/predict/daily", tags=["Prediction"])
def get_daily_predictions(
    wilayah: str = Query("Semua", description="Semua, Pusat, Utara, Barat, Selatan, Timur"),
    timeframe: str = Query("daily", description="daily, weekly, atau monthly"),
    format: str = Query("pkl", description="Format model sumber: pkl atau h5"),
):
    """Prediksi volume harian (m³) berbasis model ML aktif untuk grafik Ringkasan & Prediksi."""
    m = get_model(prefer_format=format)
    if wilayah != "Semua" and wilayah not in WILAYAH_LIST:
        raise HTTPException(
            status_code=400,
            detail=f"Wilayah '{wilayah}' tidak valid. Pilih dari: Semua, {', '.join(WILAYAH_LIST)}",
        )

    today = date.today()
    n_spots = m.spot_count_for_region(wilayah)
    mae_spot = float(m.metrik_test.get("mae", 0.895))
    # Margin interval kepercayaan proporsional terhadap sqrt(jumlah titik) * MAE
    base_margin = math.sqrt(max(1, n_spots)) * mae_spot * 1.96

    output_series: List[DailySeriesItem] = []

    if timeframe == "weekly":
        # 8 pekan historis + 4 pekan prediksi (rata-rata harian atau total mingguan: total 7 hari per pekan)
        week_starts = [today + timedelta(days=(i - 8) * 7) for i in range(12)]
        all_days = [ws + timedelta(days=d) for ws in week_starts for d in range(7)]
        daily_vols = m.predict_region_dates(wilayah, all_days)
        for idx, ws in enumerate(week_starts):
            week_total = float(daily_vols[idx * 7 : (idx + 1) * 7].sum())
            is_pred = idx >= 8
            margin = base_margin * 7 * (1.0 + 0.08 * max(0, idx - 7))
            output_series.append(
                DailySeriesItem(
                    tanggal=ws.isoformat(),
                    hari=ws.strftime("%A"),
                    volume_aktual=None if is_pred else round(week_total, 1),
                    volume_prediksi=round(week_total, 1) if is_pred else None,
                    batas_bawah=round(max(0.0, week_total - margin), 1) if is_pred else None,
                    batas_atas=round(week_total + margin, 1) if is_pred else None,
                    is_prediksi=is_pred,
                )
            )
    elif timeframe == "monthly":
        # 5 bulan historis + 3 bulan prediksi (30 hari representatif per bulan)
        for i in range(8):
            offset_m = i - 5
            year = today.year + (today.month - 1 + offset_m) // 12
            month = ((today.month - 1 + offset_m) % 12) + 1
            m_start = date(year, month, 1)
            m_days = [m_start + timedelta(days=d) for d in range(30)]
            month_total = float(m.predict_region_dates(wilayah, m_days).sum())
            is_pred = i >= 5
            margin = base_margin * 30 * (1.0 + 0.1 * max(0, i - 4))
            output_series.append(
                DailySeriesItem(
                    tanggal=m_start.isoformat(),
                    hari=m_start.strftime("%B"),
                    volume_aktual=None if is_pred else round(month_total, 1),
                    volume_prediksi=round(month_total, 1) if is_pred else None,
                    batas_bawah=round(max(0.0, month_total - margin), 1) if is_pred else None,
                    batas_atas=round(month_total + margin, 1) if is_pred else None,
                    is_prediksi=is_pred,
                )
            )
    else:
        # 30 hari referensi (-29..0) + 7 hari prediksi (1..7)
        dates = [today + timedelta(days=i) for i in range(-29, 8)]
        vols = m.predict_region_dates(wilayah, dates)
        for idx, (dt, vol) in enumerate(zip(dates, vols)):
            i = idx - 29
            is_pred = i > 0
            vol_f = float(vol)
            margin = base_margin * (1.0 + 0.05 * max(0, i))
            output_series.append(
                DailySeriesItem(
                    tanggal=dt.isoformat(),
                    hari=dt.strftime("%A"),
                    volume_aktual=None if is_pred else round(vol_f, 1),
                    volume_prediksi=round(vol_f, 1) if is_pred else None,
                    batas_bawah=round(max(0.0, vol_f - margin), 1) if is_pred else None,
                    batas_atas=round(vol_f + margin, 1) if is_pred else None,
                    is_prediksi=is_pred,
                )
            )

    return {
        "wilayah": wilayah,
        "timeframe": timeframe,
        "satuan": "m3",
        "model_version": m.versi_model,
        "model_format": m.source_format,
        "jumlah_titik": n_spots,
        "total_days": len(output_series),
        "data": output_series,
    }


@app.get("/api/predict/summary", response_model=List[RegionPrediction], tags=["Prediction"])
def get_prediction_summary(
    timeframe: str = Query("daily", description="daily, weekly, monthly"),
    format: str = Query("pkl", description="Format model sumber: pkl atau h5"),
):
    """Ringkasan prediksi per 5 wilayah kota administrasi DKI Jakarta dari model ML terlatih."""
    m = get_model(prefer_format=format)
    today = date.today()
    multiplier = 7 if timeframe == "weekly" else (30 if timeframe == "monthly" else 1)
    mae_spot = float(m.metrik_test.get("mae", 0.895))

    hist_dates = [today - timedelta(days=d) for d in range(29, -1, -1)]
    if timeframe == "weekly":
        fut_dates = [today + timedelta(days=d) for d in range(1, 29)]
    elif timeframe == "monthly":
        fut_dates = [today + timedelta(days=d) for d in range(1, 181)]
    else:
        fut_dates = [today + timedelta(days=d) for d in range(1, 8)]

    results: List[RegionPrediction] = []
    for reg in WILAYAH_LIST:
        n_spots = m.spot_count_for_region(reg)
        hist_vols = m.predict_region_dates(reg, hist_dates)
        fut_vols = m.predict_region_dates(reg, fut_dates)

        baseline_daily = float(hist_vols[-7:].mean())
        fut_daily = float(fut_vols.mean())
        period_avg = fut_daily * multiplier
        pct_change = ((fut_daily / baseline_daily) - 1.0) * 100.0 if baseline_daily > 0 else 0.0

        truk_needed = max(1, math.ceil(fut_daily / TRUCK_CAPACITY_M3))
        petugas_needed = truk_needed * CREW_PER_TRUCK

        if pct_change > 2.0:
            status = "Siaga"
        elif pct_change > 0.5:
            status = "Waspada"
        else:
            status = "Normal"

        # Sparkline titik data untuk tabel & visualisasi tren UI
        if timeframe == "weekly":
            spark = [round(float(fut_vols[i * 7 : (i + 1) * 7].sum()), 1) for i in range(4)]
        elif timeframe == "monthly":
            spark = [round(float(fut_vols[i * 30 : (i + 1) * 30].sum()), 1) for i in range(6)]
        else:
            spark = [round(float(v), 1) for v in fut_vols[:7]]

        margin = math.sqrt(max(1, n_spots)) * mae_spot * 1.96 * multiplier
        results.append(
            RegionPrediction(
                wilayah=f"Jakarta {reg}",
                volume_rata_rata=round(period_avg, 1),
                perubahan_persen=round(pct_change, 2),
                kebutuhan_truk=truk_needed,
                kebutuhan_petugas=petugas_needed,
                status_kedaruratan=status,
                jumlah_titik=n_spots,
                sparkline=spark,
                confidence_interval={
                    "min": round(max(0.0, period_avg - margin), 1),
                    "max": round(period_avg + margin, 1),
                },
            )
        )

    return results


@app.get("/api/predict/spot/{spot_id}", tags=["Prediction"])
def get_spot_prediction(
    spot_id: int,
    tanggal: Optional[str] = Query(None, description="Tanggal ISO YYYY-MM-DD (default: besok)"),
    horizon: int = Query(7, ge=1, le=30),
    format: str = Query("pkl", description="Format model sumber: pkl atau h5"),
):
    """Prediksi model ML untuk satu titik saluran PHB berdasarkan ID spot."""
    m = get_model(prefer_format=format)
    spot = m.get_spot_by_id(spot_id) or get_v3_spots_by_id().get(spot_id)
    if spot is None:
        raise HTTPException(status_code=404, detail=f"Spot ID {spot_id} tidak ditemukan di profil model / dataset PHB v3.")

    target_date = date.fromisoformat(tanggal[:10]) if tanggal else (date.today() + timedelta(days=1))
    model_alias = get_spot_aliases_by_id().get(spot_id)
    titik_name = model_alias or spot.get("lps") or spot.get("titik_lokasi")
    pred_one = m.predict_one(
        titik_lokasi=titik_name,
        tanggal=target_date,
        kecamatan=spot.get("kec"),
        wilayah=spot.get("wilayah"),
    )
    forecast = m.forecast_titik(titik_name, target_date, horizon_hari=horizon)
    vol_m3 = round(float(pred_one["prediksi_m3"]), 2)
    truk = max(1, math.ceil(vol_m3 / TRUCK_CAPACITY_M3))

    if vol_m3 >= 2.2:
        status = "Siaga"
        catatan = "Beban volume harian tinggi di atas persentil ke-95; siagakan armada & alat bantu."
    elif vol_m3 >= 1.5:
        status = "Waspada"
        catatan = "Volume berada di atas rata-rata saluran PHB; pantau debit & rutinitas angkut."
    else:
        status = "Normal"
        catatan = "Kondisi aliran normal dan terkendali sesuai pola historis."

    return {
        "spot_id": spot_id,
        "lps": spot.get("lps"),
        "wilayah": pred_one["wilayah"],
        "kecamatan": pred_one["kecamatan"],
        "tanggal": target_date.isoformat(),
        "volume_prediksi_m3": vol_m3,
        "satuan": "m3",
        "status_kedaruratan": status,
        "rekomendasi_truk": truk,
        "rekomendasi_petugas": truk * CREW_PER_TRUCK,
        "catatan_model": catatan,
        "model_version": m.versi_model,
        "model_format": m.source_format,
        "forecast": [{"tanggal": x["tanggal"], "prediksi_m3": x["prediksi_m3"]} for x in forecast],
    }


@app.get("/api/predict/titik", tags=["Prediction"])
def predict_by_name(
    titik: str = Query(..., description="Nama titik lokasi / LPS"),
    tanggal: str = Query(default_factory=lambda: (date.today() + timedelta(days=1)).isoformat()),
    horizon: int = Query(1, ge=1, le=90),
    format: str = Query("pkl", description="Format model sumber: pkl atau h5"),
):
    """Prediksi langsung berdasarkan nama titik/LPS (kompatibel dengan bridge CLI)."""
    m = get_model(prefer_format=format)
    if horizon == 1:
        return m.predict_one(titik, tanggal)
    return {
        "titik_lokasi": normalisasi_nama_titik(titik),
        "tanggal_mulai": tanggal,
        "horizon_hari": horizon,
        "model_version": m.versi_model,
        "model_format": m.source_format,
        "forecast": m.forecast_titik(titik, tanggal, horizon_hari=horizon),
    }


@app.post("/api/predict/custom", tags=["Inference"])
def predict_custom(req: CustomPredictionRequest):
    """Endpoint inferensi langsung memakai model terlatih .pkl / .h5."""
    m = get_model(prefer_format=req.model_format)
    target_date = date.fromisoformat(req.tanggal[:10]) if req.tanggal else (date.today() + timedelta(days=1))

    if req.spot_id is not None:
        spot = m.get_spot_by_id(req.spot_id) or get_v3_spots_by_id().get(req.spot_id)
        model_alias = get_spot_aliases_by_id().get(req.spot_id)
        if spot:
            titik_nama = req.titik_lokasi or model_alias or spot.get("lps") or spot.get("titik_lokasi")
            kec = req.kecamatan or spot.get("kec")
            wil = spot.get("wilayah") or req.wilayah
        else:
            titik_nama = req.titik_lokasi or model_alias or req.wilayah
            kec = req.kecamatan
            wil = req.wilayah
    else:
        titik_nama = req.titik_lokasi or req.wilayah
        kec = req.kecamatan
        wil = req.wilayah

    is_rain = req.is_musim_hujan
    if is_rain is None and req.curah_hujan_mm > 0:
        is_rain = True

    res = m.predict_one(
        titik_lokasi=titik_nama,
        tanggal=target_date,
        kecamatan=kec,
        wilayah=wil,
        is_musim_hujan_override=(1.0 if is_rain else 0.0) if is_rain is not None else None,
        is_hari_libur_override=(1.0 if req.is_hari_libur else 0.0) if req.is_hari_libur is not None else None,
    )
    est_m3 = float(res["prediksi_m3"])
    truk = max(1, math.ceil(est_m3 / TRUCK_CAPACITY_M3))

    return {
        "wilayah": res["wilayah"],
        "titik_lokasi": res["titik_lokasi"],
        "tanggal": res["tanggal"],
        "estimasi_volume_m3": round(est_m3, 3),
        "satuan": "m3",
        "estimasi_truk": truk,
        "estimasi_petugas": truk * CREW_PER_TRUCK,
        "status_kedaruratan": "Siaga" if est_m3 >= 2.2 else ("Waspada" if est_m3 >= 1.5 else "Normal"),
        "model_engine": f"{m.nama_model} ({m.versi_model}) via .{m.source_format}",
    }


if __name__ == "__main__":
    import uvicorn
    print("[SiPeka] Menjalankan server FastAPI di http://127.0.0.1:8000 ...")
    uvicorn.run("main:app", host="127.0.0.1", port=8000, reload=True)
