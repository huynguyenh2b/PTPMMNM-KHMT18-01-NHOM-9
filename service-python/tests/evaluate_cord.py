import csv
import os
import sys

sys.path.insert(0, os.path.abspath(os.path.join(os.path.dirname(__file__), "..")))
from app.field_parser import parse_receipt_fields
from app.ocr_engine import run_ocr
from app.preprocess import preprocess_receipt_image

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
SAMPLE_DIR = os.path.join(ROOT, "data", "sample")
GT_CSV = os.path.join(SAMPLE_DIR, "ground_truth.csv")

def evaluate(split_filter="held_out"):
    total = 0
    hits = {"store_name": 0, "purchase_date": 0, "total_amount": 0}

    with open(GT_CSV, encoding="utf-8") as f:
        for row in csv.DictReader(f):
            if split_filter and row["split"] != split_filter:
                continue
            total += 1
            img_path = os.path.join(SAMPLE_DIR, row["image_file"])
            with open(img_path, "rb") as img_f:
                proc = preprocess_receipt_image(img_f.read())
            raw_text, conf = run_ocr(proc)
            fields, _, _ = parse_receipt_fields(raw_text, conf)

            store_ok = (fields["store_name"] or "").strip().lower() == row["store_name"].strip().lower()
            date_ok = fields["purchase_date"] == row["purchase_date"]
            amt_ok = fields["total_amount"] == int(row["total_amount"])

            hits["store_name"] += int(store_ok)
            hits["purchase_date"] += int(date_ok)
            hits["total_amount"] += int(amt_ok)
            print(f"[{row['image_file']}] store={store_ok}, date={date_ok}, amount={amt_ok} -> {fields}")

    print(f"\n=== KET QUA DANH GIA ({split_filter}, n={total}) ===")
    for k, v in hits.items():
        pct = (v / total * 100) if total else 0.0
        print(f" - {k}: {v}/{total} ({pct:.1f}%)")

if __name__ == "__main__":
    evaluate("held_out")
