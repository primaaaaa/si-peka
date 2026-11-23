"""Engine inferensi ML portabel SiPeka untuk model `.pkl` dan `.h5`.

Mengeksekusi bobot model PySpark PipelineModel (StringIndexer + OneHotEncoder
+ StandardScaler + LinearRegression) murni menggunakan NumPy tanpa JVM/Spark.
"""

from __future__ import annotations

import json
import math
import pickle
import re
from datetime import date, timedelta
from pathlib import Path
from typing import Any

import h5py
import numpy as np

BULAN_MUSIM_HUJAN = {10, 11, 12, 1, 2, 3, 4}

# Hari libur nasional resmi Indonesia yang selaras dengan pipeline training
HARI_LIBUR_NASIONAL = {
    "2018-01-01", "2018-02-16", "2018-03-17", "2018-03-30", "2018-04-14",
    "2018-05-01", "2018-05-10", "2018-05-29", "2018-06-01", "2018-06-15",
    "2018-06-16", "2018-08-17", "2018-08-22", "2018-09-11", "2018-11-20",
    "2018-12-25",
    "2020-01-01", "2020-01-25", "2020-03-22", "2020-03-25", "2020-04-10",
    "2020-05-01", "2020-05-07", "2020-05-21", "2020-05-24", "2020-05-25",
    "2020-06-01", "2020-07-31", "2020-08-17", "2020-08-20", "2020-10-29",
    "2020-12-25",
    "2021-01-01", "2021-02-12", "2021-03-11", "2021-03-14", "2021-04-02",
    "2021-05-01", "2021-05-13", "2021-05-14", "2021-05-26", "2021-06-01",
    "2021-07-20", "2021-08-11", "2021-08-17", "2021-10-20", "2021-12-25",
    "2026-01-01", "2026-03-20", "2026-03-21", "2026-05-01", "2026-05-27",
    "2026-06-01", "2026-08-17", "2026-12-25",
}

WILAYAH_LIST = ("Pusat", "Utara", "Barat", "Selatan", "Timur")


def normalisasi_nama_titik(teks: Any) -> str:
    """Normalisasi nama titik/LPS agar identik dengan pipeline PySpark Step 4."""
    s = str(teks or "").strip().upper().replace(",", ".")
    s = re.sub(r"^[\s.,;:-]+", "", s)
    s = re.sub(r"\s+", " ", s).strip()
    return s


def normalisasi_wilayah_short(wilayah: str | None) -> str | None:
    """Ubah nama wilayah ('Jakarta Barat', 'KOTA ADM. JAKARTA BARAT', 'Barat') -> 'Barat'."""
    if not wilayah:
        return None
    w = str(wilayah).strip().upper().replace("KOTA ADM.", "").replace("JAKARTA", "").strip()
    for reg in WILAYAH_LIST:
        if reg.upper() == w:
            return reg
    return None


def hitung_fitur_kalender_dict(
    tgl: date,
    is_musim_hujan_override: float | None = None,
    is_hari_libur_override: float | None = None,
) -> dict[str, float]:
    """Hitung 14 fitur kalender identik dengan PySpark Step 4 (`clean_features.py`)."""
    iso = tgl.isoweekday()
    dow_spark = 1.0 if iso == 7 else float(iso + 1)
    bulan = float(tgl.month)
    hari_bulan = float(tgl.day)
    is_weekend = 1.0 if dow_spark in (1.0, 7.0) else 0.0
    minggu_ke = float(math.ceil(tgl.day / 7.0))
    kuartal = float((tgl.month - 1) // 3 + 1)
    hari_tahun = float(tgl.timetuple().tm_yday)
    is_musim_hujan = (
        float(is_musim_hujan_override)
        if is_musim_hujan_override is not None
        else (1.0 if tgl.month in BULAN_MUSIM_HUJAN else 0.0)
    )
    is_libur = (
        float(is_hari_libur_override)
        if is_hari_libur_override is not None
        else (1.0 if tgl.isoformat() in HARI_LIBUR_NASIONAL else 0.0)
    )

    sudut_bulan = 2.0 * math.pi * (bulan - 1.0) / 12.0
    sudut_hari = 2.0 * math.pi * (dow_spark - 1.0) / 7.0

    return {
        "tahun": float(tgl.year),
        "bulan": bulan,
        "hari_dalam_bulan": hari_bulan,
        "hari_dalam_minggu": dow_spark,
        "is_weekend": is_weekend,
        "minggu_ke": minggu_ke,
        "kuartal": kuartal,
        "hari_ke_dalam_tahun": hari_tahun,
        "bulan_sin": math.sin(sudut_bulan),
        "bulan_cos": math.cos(sudut_bulan),
        "hari_sin": math.sin(sudut_hari),
        "hari_cos": math.cos(sudut_hari),
        "is_musim_hujan": is_musim_hujan,
        "is_hari_libur": is_libur,
    }


def _decode_str_array(arr: Any) -> list[str]:
    return [x.decode("utf-8") if isinstance(x, (bytes, bytearray)) else str(x) for x in arr]


def _decode_scalar_str(val: Any) -> str:
    if isinstance(val, (bytes, bytearray)):
        return val.decode("utf-8")
    return str(val)


class SiPekaPortableModel:
    """Model portabel NumPy dari bobot `.pkl` atau `.h5`."""

    def __init__(
        self,
        bundle: dict[str, Any],
        source_format: str = "pkl",
        source_path: str = "",
        v3_forecast_embedded: list[dict[str, Any]] | None = None,
    ) -> None:
        self.bundle = bundle
        self.source_format = source_format
        self.source_path = source_path
        self.versi_model: str = bundle["versi_model"]
        self.nama_model: str = bundle["model"]
        self.versi_fitur: str = bundle["versi_fitur"]
        self.exported_at: str = bundle.get("exported_at", "")
        self.fitur_numerik: list[str] = bundle["fitur_numerik"]
        self.kolom_kategorik: list[str] = bundle["kolom_kategorik"]
        self.indexer_labels: dict[str, list[str]] = bundle["indexer_labels"]
        self.indexer_maps: dict[str, dict[str, int]] = {
            kol: {lbl: i for i, lbl in enumerate(labels)}
            for kol, labels in self.indexer_labels.items()
        }
        self.ohe_sizes: list[int] = bundle["ohe_sizes"]
        self.scaler_std = np.asarray(bundle["scaler_std"], dtype=np.float64)
        self.coefficients = np.asarray(bundle["coefficients"], dtype=np.float64)
        self.intercept = float(bundle["intercept"])
        self.default_historis_global: dict[str, float] = bundle["default_historis_global"]
        self.profil_titik: dict[str, dict[str, Any]] = bundle["profil_titik"]
        self.metrik_validation: dict[str, float] = bundle.get("metrik_validation", {})
        self.metrik_test: dict[str, float] = bundle.get("metrik_test", {})
        self.v3_forecast_embedded = v3_forecast_embedded

        n_num = len(self.fitur_numerik)
        std_safe = np.where(self.scaler_std > 0, self.scaler_std, 1.0)
        std_mask = np.where(self.scaler_std > 0, 1.0, 0.0)
        self.effective_weights = (self.coefficients / std_safe) * std_mask
        self.num_weights = self.effective_weights[:n_num]

        self.cat_weight_slices: dict[str, np.ndarray] = {}
        offset = n_num
        for kol, size in zip(self.kolom_kategorik, self.ohe_sizes):
            self.cat_weight_slices[kol] = self.effective_weights[offset : offset + size]
            offset += size

        # Precompute matriks fitur historis & bias kategorikal untuk inferensi batch regional (< 5 ms)
        self._build_region_matrices()

    def _build_region_matrices(self) -> None:
        self._cal_cols = self.fitur_numerik[:14]
        self._hist_cols = self.fitur_numerik[14:]
        self._cal_weights = self.num_weights[:14]
        self._hist_weights = self.num_weights[14:]

        self._region_spot_bases: dict[str, np.ndarray] = {}
        self._spot_by_id: dict[int, dict[str, Any]] = {}

        grouped_bases: dict[str, list[float]] = {w: [] for w in WILAYAH_LIST}

        for kunci, profil in self.profil_titik.items():
            info_v3 = profil.get("info_phb_v3")
            if isinstance(info_v3, dict) and info_v3.get("id") is not None:
                self._spot_by_id[int(info_v3["id"])] = {
                    **info_v3,
                    "titik_lokasi": kunci,
                    "lps_asli": profil.get("lps_asli", info_v3.get("lps", kunci)),
                }

            hist = profil.get("fitur_historis", {})
            x_hist = np.array(
                [float(hist.get(c, self.default_historis_global.get(c, 0.0))) for c in self._hist_cols],
                dtype=np.float64,
            )
            base_score = self.intercept + float(np.dot(self._hist_weights, x_hist))

            kec = normalisasi_nama_titik(profil.get("kecamatan") or "TIDAK DIKETAHUI")
            wil = normalisasi_nama_titik(profil.get("wilayah") or "TIDAK DIKETAHUI")
            nilai_kat = {"titik_lokasi": kunci, "kecamatan": kec, "wilayah": wil}
            for kol in self.kolom_kategorik:
                peta = self.indexer_maps[kol]
                idx = peta.get(nilai_kat[kol], len(peta))
                w_slice = self.cat_weight_slices[kol]
                if 0 <= idx < len(w_slice):
                    base_score += float(w_slice[idx])

            wil_short = normalisasi_wilayah_short(wil)
            if wil_short in grouped_bases:
                grouped_bases[wil_short].append(base_score)

        for w in WILAYAH_LIST:
            self._region_spot_bases[w] = np.asarray(grouped_bases[w], dtype=np.float64)

        self._all_spot_bases = np.concatenate([self._region_spot_bases[w] for w in WILAYAH_LIST])

    def get_spot_by_id(self, spot_id: int) -> dict[str, Any] | None:
        return self._spot_by_id.get(spot_id)

    def predict_region_dates(self, wilayah: str, dates: list[date]) -> np.ndarray:
        """Hitung total volume prediksi model (m³) per tanggal untuk 1 wilayah atau 'Semua'."""
        if wilayah == "Semua":
            bases = self._all_spot_bases
        else:
            short = normalisasi_wilayah_short(wilayah)
            if short not in self._region_spot_bases:
                raise ValueError(f"Wilayah tidak valid: {wilayah}")
            bases = self._region_spot_bases[short]

        cal_matrix = np.array(
            [
                [hitung_fitur_kalender_dict(d)[c] for c in self._cal_cols]
                for d in dates
            ],
            dtype=np.float64,
        )
        cal_offsets = cal_matrix @ self._cal_weights  # shape: (len(dates),)
        # Broadcast (len(dates), 1) + (1, n_spots) -> clamp >= 0 -> sum per date
        preds = np.maximum(0.0, cal_offsets[:, None] + bases[None, :])
        return preds.sum(axis=1)

    def spot_count_for_region(self, wilayah: str) -> int:
        if wilayah == "Semua":
            return int(len(self._all_spot_bases))
        short = normalisasi_wilayah_short(wilayah)
        if short not in self._region_spot_bases:
            return 0
        return int(len(self._region_spot_bases[short]))

    def predict_one(
        self,
        titik_lokasi: str,
        tanggal: str | date,
        kecamatan: str | None = None,
        wilayah: str | None = None,
        fitur_historis_override: dict[str, float] | None = None,
        is_musim_hujan_override: float | None = None,
        is_hari_libur_override: float | None = None,
    ) -> dict[str, Any]:
        """Prediksi volume sampah (m³) untuk 1 titik dan 1 tanggal (< 1 ms)."""
        tgl = date.fromisoformat(tanggal[:10]) if isinstance(tanggal, str) else tanggal
        kunci_titik = normalisasi_nama_titik(titik_lokasi)
        profil = self.profil_titik.get(kunci_titik, {})

        kec = normalisasi_nama_titik(kecamatan or profil.get("kecamatan") or "TIDAK DIKETAHUI")
        wil = normalisasi_nama_titik(wilayah or profil.get("wilayah") or "TIDAK DIKETAHUI")

        kal = hitung_fitur_kalender_dict(
            tgl,
            is_musim_hujan_override=is_musim_hujan_override,
            is_hari_libur_override=is_hari_libur_override,
        )
        hist = dict(self.default_historis_global)
        if "fitur_historis" in profil:
            hist.update(profil["fitur_historis"])
        if fitur_historis_override:
            hist.update({k: float(v) for k, v in fitur_historis_override.items() if v is not None})

        semua_num = {**kal, **hist}
        x_num = np.array([float(semua_num.get(c, 0.0)) for c in self.fitur_numerik], dtype=np.float64)
        skor = float(self.intercept + np.dot(self.num_weights, x_num))

        nilai_kat = {"titik_lokasi": kunci_titik, "kecamatan": kec, "wilayah": wil}
        for kol in self.kolom_kategorik:
            peta = self.indexer_maps[kol]
            idx = peta.get(nilai_kat[kol], len(peta))
            w_slice = self.cat_weight_slices[kol]
            if 0 <= idx < len(w_slice):
                skor += float(w_slice[idx])

        y_pred = round(max(0.0, skor), 4)
        return {
            "tanggal": tgl.isoformat(),
            "titik_lokasi": kunci_titik,
            "lps_asli": profil.get("lps_asli", titik_lokasi),
            "kecamatan": kec,
            "wilayah": wil,
            "prediksi_m3": y_pred,
            "model_version": self.versi_model,
            "model_format": self.source_format,
            "koordinat": {
                "lat": profil.get("lat"),
                "lng": profil.get("lng"),
            },
            "info_phb_v3": profil.get("info_phb_v3"),
        }

    def forecast_titik(
        self,
        titik_lokasi: str,
        tanggal_mulai: str | date,
        horizon_hari: int = 30,
    ) -> list[dict[str, Any]]:
        """Prediksi rentang `horizon_hari` ke depan untuk satu titik lokasi."""
        tgl0 = date.fromisoformat(tanggal_mulai[:10]) if isinstance(tanggal_mulai, str) else tanggal_mulai
        return [self.predict_one(titik_lokasi, tgl0 + timedelta(days=i)) for i in range(horizon_hari)]


def load_from_pkl(path_pkl: Path) -> SiPekaPortableModel:
    """Muat model dari file `.pkl`."""
    with open(path_pkl, "rb") as fp:
        bundle = pickle.load(fp)
    return SiPekaPortableModel(bundle, source_format="pkl", source_path=str(path_pkl))


def load_from_h5(path_h5: Path) -> SiPekaPortableModel:
    """Muat model lengkap (bobot, encoder, profil titik, dan forecast v3) dari file `.h5`."""
    with h5py.File(path_h5, "r") as f:
        fitur_numerik = _decode_str_array(f["features/fitur_numerik"][:])
        kolom_kategorik = _decode_str_array(f["features/kolom_kategorik"][:])
        default_historis_global = json.loads(_decode_scalar_str(f["features"].attrs["default_historis_global_json"]))
        indexer_labels = {
            kol: _decode_str_array(f["encoders"][kol][:])
            for kol in kolom_kategorik
        }
        profil_titik = json.loads(_decode_scalar_str(f["serving/profil_titik_json"][0]))
        v3_forecast = None
        if "titik_phb_v3_forecast_json" in f["serving"]:
            v3_forecast = json.loads(_decode_scalar_str(f["serving/titik_phb_v3_forecast_json"][0]))

        bundle = {
            "versi_model": _decode_scalar_str(f.attrs["versi_model"]),
            "model": _decode_scalar_str(f.attrs["model"]),
            "versi_fitur": _decode_scalar_str(f.attrs["versi_fitur"]),
            "exported_at": _decode_scalar_str(f.attrs.get("exported_at", "")),
            "fitur_numerik": fitur_numerik,
            "kolom_kategorik": kolom_kategorik,
            "indexer_labels": indexer_labels,
            "ohe_sizes": [int(x) for x in f["weights/ohe_sizes"][:]],
            "scaler_std": f["weights/scaler_std"][:].tolist(),
            "coefficients": f["weights/coefficients"][:].tolist(),
            "intercept": float(f["weights/intercept"][0]),
            "default_historis_global": default_historis_global,
            "profil_titik": profil_titik,
            "metrik_validation": json.loads(_decode_scalar_str(f.attrs.get("metrik_validation_json", "{}"))),
            "metrik_test": json.loads(_decode_scalar_str(f.attrs.get("metrik_test_json", "{}"))),
        }

    return SiPekaPortableModel(
        bundle,
        source_format="h5",
        source_path=str(path_h5),
        v3_forecast_embedded=v3_forecast,
    )


def load_active_model(models_dir: Path, prefer_format: str = "pkl") -> SiPekaPortableModel:
    """Muat model aktif dari `models_dir` dengan dukungan `.pkl` dan `.h5`."""
    pkl_path = models_dir / "active_model.pkl"
    h5_path = models_dir / "active_model.h5"

    if prefer_format == "h5":
        if h5_path.exists():
            return load_from_h5(h5_path)
        if pkl_path.exists():
            return load_from_pkl(pkl_path)
    else:
        if pkl_path.exists():
            return load_from_pkl(pkl_path)
        if h5_path.exists():
            return load_from_h5(h5_path)

    raise FileNotFoundError(f"Model active_model.pkl / active_model.h5 tidak ditemukan di {models_dir}")
