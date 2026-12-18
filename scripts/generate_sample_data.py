import csv
import os
from PIL import Image, ImageDraw, ImageFont

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SAMPLE_DIR = os.path.join(BASE_DIR, "data", "sample")
DEV_DIR = os.path.join(SAMPLE_DIR, "images")
HELD_OUT_DIR = os.path.join(SAMPLE_DIR, "held_out_images")
os.makedirs(DEV_DIR, exist_ok=True)
os.makedirs(HELD_OUT_DIR, exist_ok=True)

FONT_PATH = "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"
font_title = ImageFont.truetype(FONT_PATH, 28)
font_body = ImageFont.truetype(FONT_PATH, 22)

RECEIPTS = [
    ("hd_01_winmart.png", "dev", "winmart", "SIEU THI WINMART HA NOI", "2026-11-15", "15/11/2026", 58000, [
        "SIEU THI WINMART HA NOI",
        "Dia chi: Ha Dong, Ha Noi",
        "Ngay mua: 15/11/2026",
        "------------------------------",
        "1. Sua tuoi 1L        32.000",
        "2. Banh mi goi        26.000",
        "------------------------------",
        "TONG CONG:            58.000",
        "Cam on quy khach!"
    ]),
    ("hd_02_highlands.png", "dev", "highlands", "HIGHLANDS COFFEE", "2026-11-16", "16/11/2026", 65000, [
        "HIGHLANDS COFFEE",
        "Hoa don ban hang",
        "Ngay: 16/11/2026",
        "------------------------------",
        "Tra Sen Vang (L)      65.000",
        "------------------------------",
        "THANH TOAN:           65.000"
    ]),
    ("hd_03_circlek.png", "dev", "circlek", "CIRCLE K VIETNAM", "2026-11-18", "18/11/2026", 42000, [
        "CIRCLE K VIETNAM",
        "Ngay: 18/11/2026",
        "------------------------------",
        "Mi tron               25.000",
        "Nuoc suoi             17.000",
        "------------------------------",
        "TONG TIEN:            42.000"
    ]),
    ("hd_demo_ocr_88k.png", "dev", "demo", "CUA HANG TIEN LOI ABC", "2026-11-20", "20/11/2026", 88000, [
        "CUA HANG TIEN LOI ABC",
        "Ngay: 20/11/2026",
        "------------------------------",
        "Do dung hoc tap       88.000",
        "------------------------------",
        "TONG CONG:            88.000"
    ]),
    ("held_01_fahasa.png", "held_out", "fahasa", "NHA SACH FAHASA", "2026-11-21", "21/11/2026", 125000, [
        "NHA SACH FAHASA",
        "Phieu thanh toan",
        "Ngay mua: 21/11/2026",
        "------------------------------",
        "Giao trinh Python    125.000",
        "------------------------------",
        "TONG THANH TOAN:     125.000"
    ]),
    ("held_02_gs25.png", "held_out", "gs25", "CUA HANG GS25", "2026-11-22", "22/11/2026", 39000, [
        "CUA HANG GS25",
        "Ngay: 22/11/2026",
        "------------------------------",
        "Com nam ca hoi        24.000",
        "Tra xanh              15.000",
        "------------------------------",
        "PHAI TRA:             39.000"
    ]),
]

gt_path = os.path.join(SAMPLE_DIR, "ground_truth.csv")
with open(gt_path, "w", newline="", encoding="utf-8") as f:
    writer = csv.writer(f)
    writer.writerow(["image_file", "split", "store_template", "store_name", "purchase_date", "total_amount"])
    for fname, split, tmpl, store, pdate, _, amount, lines in RECEIPTS:
        out_dir = DEV_DIR if split == "dev" else HELD_OUT_DIR
        img = Image.new("RGB", (640, 480), "white")
        draw = ImageDraw.Draw(img)
        y = 35
        for idx, line in enumerate(lines):
            draw.text((40, y), line, fill="black", font=font_title if idx == 0 else font_body)
            y += 44 if idx == 0 else 38
        img.save(os.path.join(out_dir, fname))
        rel_path = f"{'images' if split == 'dev' else 'held_out_images'}/{fname}"
        writer.writerow([rel_path, split, tmpl, store, pdate, amount])

sample_csv = os.path.join(SAMPLE_DIR, "so_chi_tieu_mau.csv")
with open(sample_csv, "w", newline="", encoding="utf-8-sig") as f:
    writer = csv.writer(f)
    writer.writerow(["ID", "Ngay_mua", "Cua_hang", "Nhom_chi", "Tong_tien_VND", "Ma_hoa_don_anh", "Ghi_chu"])
    writer.writerow([1, "2026-11-05", "Cơm bình dân Sinh viên", "Ăn uống", 45000, "", "Dữ liệu mẫu tháng 11"])
    writer.writerow([2, "2026-11-10", "Cây xăng Petrolimex", "Đi lại", 70000, "", "Dữ liệu mẫu tháng 11"])
    writer.writerow([3, "2026-11-12", "Nhà sách Tiến Thọ", "Học tập", 85000, "", "Dữ liệu mẫu tháng 11"])
    writer.writerow([4, "2026-11-20", "CUA HANG TIEN LOI ABC", "Học tập", 58000, "hd_01_winmart.png", "Đã sửa từ 88.000 xuống 58.000"])

print("Da tao xong anh hoa don mau, ground_truth.csv va so_chi_tieu_mau.csv")
