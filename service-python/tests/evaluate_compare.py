import csv
import mimetypes
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "service-python"))

from app.field_parser import parse_receipt_fields
from app.gemini_vision import analyze_receipt_with_gemini
from app.ocr_engine import run_ocr
from app.preprocess import preprocess_receipt_image


def norm_str(v):
    return " ".join(str(v or "").strip().lower().split())


def find_labels_csv():
    for p in (ROOT / "data").rglob("*.csv"):
        if "held" in p.name.lower() or "label" in p.name.lower() or "ground" in p.name.lower():
            return p
    return None


def evaluate_engine(rows, base_dir, use_gemini=False):
    stats = {"store_name": 0, "purchase_date": 0, "total_amount": 0}
    total_ms = 0
    for r in rows:
        img_path = base_dir / r["image_file"]
        if not img_path.exists():
            continue
        img_bytes = img_path.read_bytes()
        mime = mimetypes.guess_type(img_path.name)[0] or "image/png"
        t0 = time.perf_counter()
        if use_gemini:
            res = analyze_receipt_with_gemini(img_bytes, mime)
            fields = res[0] if res else {}
        else:
            raw_text, conf = run_ocr(preprocess_receipt_image(img_bytes))
            fields, _, _ = parse_receipt_fields(raw_text, conf)
        total_ms += int((time.perf_counter() - t0) * 1000)

        if norm_str(fields.get("store_name")) == norm_str(r["store_name"]):
            stats["store_name"] += 1
        if str(fields.get("purchase_date") or "").strip() == str(r["purchase_date"]).strip():
            stats["purchase_date"] += 1
        if str(fields.get("total_amount") or "").strip() == str(r["total_amount"]).strip():
            stats["total_amount"] += 1

    n = max(len(rows), 1)
    return {k: f"{v}/{n} ({v * 100 / n:.1f}%)" for k, v in stats.items()}, total_ms // n


def main():
    csv_path = find_labels_csv()
    if not csv_path:
        print("Khong tim thay file CSV nhan chuan trong thu muc data/.")
        return

    with csv_path.open("r", encoding="utf-8-sig") as f:
        rows = list(csv.DictReader(f))

    print(f"=== DANH GIA CHUAN CORD ({csv_path.relative_to(ROOT)}, n={len(rows)}) ===")
    tess_acc, tess_ms = evaluate_engine(rows, csv_path.parent, use_gemini=False)
    print(f"[Tesseract Offline] ~{tess_ms}ms/anh -> {tess_acc}")

    gem_acc, gem_ms = evaluate_engine(rows, csv_path.parent, use_gemini=True)
    print(f"[Gemini Vision AI ] ~{gem_ms}ms/anh -> {gem_acc}")


if __name__ == "__main__":
    main()
