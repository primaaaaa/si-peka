"""CLI bridge ringan untuk inferensi model `.pkl` / `.h5` langsung dari Laravel.

Memungkinkan Laravel mendapatkan prediksi langsung dari model terlatih meski
server HTTP FastAPI belum dinyalakan.
"""

from __future__ import annotations

import argparse
import json
from datetime import date, timedelta
from pathlib import Path

from model_engine import load_active_model

MODEL_DIR = Path(__file__).resolve().parent / "models"


def main() -> int:
    parser = argparse.ArgumentParser(description="CLI inferensi model SiPeka (.pkl / .h5)")
    parser.add_argument("--action", choices=["info", "predict", "daily", "summary", "spot"], default="predict")
    parser.add_argument("--spot-id", type=int, default=0)
    parser.add_argument("--titik", type=str, default="")
    parser.add_argument("--wilayah", type=str, default="Semua")
    parser.add_argument("--timeframe", choices=["daily", "weekly", "monthly"], default="daily")
    parser.add_argument("--tanggal", type=str, default=(date.today() + timedelta(days=1)).isoformat())
    parser.add_argument("--horizon", type=int, default=1)
    parser.add_argument("--format", choices=["pkl", "h5"], default="pkl")
    args = parser.parse_args()

    model = load_active_model(MODEL_DIR, prefer_format=args.format)

    if args.action == "info":
        out = {
            "versi_model": model.versi_model,
            "model": model.nama_model,
            "versi_fitur": model.versi_fitur,
            "format": model.source_format,
            "jumlah_profil_titik": len(model.profil_titik),
            "metrik_validation": model.metrik_validation,
            "metrik_test": model.metrik_test,
        }
    elif args.action == "predict":
        if not args.titik:
            raise SystemExit("--titik wajib diisi untuk --action predict")
        if args.horizon <= 1:
            out = model.predict_one(args.titik, args.tanggal)
        else:
            out = {
                "titik_lokasi": args.titik,
                "tanggal_mulai": args.tanggal,
                "horizon_hari": args.horizon,
                "model_version": model.versi_model,
                "model_format": model.source_format,
                "forecast": model.forecast_titik(args.titik, args.tanggal, args.horizon),
            }
    else:
        from main import get_daily_predictions, get_prediction_summary, get_spot_prediction

        if args.action == "daily":
            out = get_daily_predictions(wilayah=args.wilayah, timeframe=args.timeframe, format=args.format)
            out["data"] = [item.model_dump() for item in out["data"]]
        elif args.action == "spot":
            out = get_spot_prediction(spot_id=args.spot_id, tanggal=args.tanggal, horizon=args.horizon, format=args.format)
        else:
            out = [item.model_dump() for item in get_prediction_summary(timeframe=args.timeframe, format=args.format)]

    print(json.dumps(out, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
