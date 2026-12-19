import json
import os
import re
import unicodedata
import urllib.request
from typing import Dict, List, Optional, Tuple

CATEGORY_RULES: List[Tuple[str, Tuple[str, ...]]] = [
    ("Ăn uống", (
        "banh", "my", "mi", "pho", "bun", "com", "chao", "xoi", "thit", "ca", "ga", "bo", "heo",
        "suon", "hu tieu", "tom", "rau", "cu", "qua", "trai cay", "sua", "tra", "cafe", "ca phe",
        "nuoc", "lavie", "aquafina", "coca", "pepsi", "sting", "redbull", "bia", "ruou", "kem",
        "keo", "snack", "bim bim", "mi tom", "hao hao", "trung", "dau an", "nuoc mam", "gia vi",
        "duong", "muoi", "ga ran", "pizza", "burger", "do uong", "an sang", "an trua", "an toi",
        "lau", "nuong", "hai san", "sinh to", "tra sua", "matcha", "latte", "espresso", "sandwich",
        "hamburger", "xuc xich"
    )),
    ("Y tế", (
        "thuoc", "vitamin", "panadol", "paracetamol", "hapacol", "khang sinh", "siro", "nho mat",
        "bong bang", "con y te", "oxy gia", "nhiet ke", "kham benh", "benh vien", "nha thuoc",
        "pharmacity", "long chau", "an khang", "thuc pham chuc nang", "dau gio", "cao dan"
    )),
    ("Sinh hoạt", (
        "khau trang", "giay ve sinh", "khan giay", "khan uot", "xa phong", "sua tam", "dau goi",
        "dau xa", "kem danh rang", "ban chai", "bot giat", "nuoc giat", "nuoc xa", "nuoc rua chen",
        "nuoc lau san", "tay rua", "tui rac", "choi", "thung", "moc ao", "pin", "bong den",
        "o cam", "day dien", "do gia dung", "my pham", "sua rua mat", "kem chong nang", "son",
        "dao cao rau", "tam bong", "bvs", "ta bim", "bim"
    )),
    ("Đi lại", (
        "xang", "dau diesel", "petrolimex", "pvoil", "grab", "be", "xanh sm", "taxi", "ve xe",
        "xe buyt", "bus", "tau", "ve may bay", "gui xe", "bai do xe", "rua xe", "thay nhot",
        "sua xe", "lop xe", "cau duong", "etc", "vetc", "epass"
    )),
    ("Học tập", (
        "sach", "vo", "but", "thuoc ke", "tay", "gom", "giay a4", "photo", "in an", "hoc phi",
        "khoa hoc", "fahasa", "nha sach", "van phong pham", "ba lo", "cap sach", "may tinh casio"
    )),
    ("Tiền điện", ("tien dien", "evn", "dien luc", "hoa don dien", "kwh")),
    ("Tiền nước", ("tien nuoc", "cap nuoc", "nuoc sach", "hoa don nuoc")),
    ("Tiền nhà", ("tien nha", "tien phong", "thue nha", "thue phong", "phi dich vu", "phi quan ly", "chung cu")),
    ("Phí liên lạc", ("nap the", "cuoc dien thoai", "viettel", "vinaphone", "mobifone", "internet", "wifi", "fpt telecom", "vnpt", "4g", "5g", "data")),
]

IGNORE_LINE_KEYWORDS = (
    "tong cong", "tong tien", "thanh toan", "tong thanh toan", "total", "subtotal", "amount",
    "phai tra", "tien khach", "khach dua", "tien thua", "tien thoi", "tien mat", "giam gia",
    "chiet khau", "vat", "thue", "hoa don", "phieu tinh tien", "ngay", "gio", "thu ngan",
    "nhan vien", "cam on", "hen gap lai", "dia chi", "dien thoai", "hotline", "mst",
    "ma so thue", "so hd", "ma hd", "tphcm", "tp.hcm", "ha noi", "da nang", "phuong",
    "quan ", "ban so", "banso", "tong sl", "phuong thuc"
)

IGNORE_EXACT_NAMES = {"tong", "tổng", "kha", "khach", "khách", "tien", "tiền", "total", "dt", "pt", "tel"}


def _strip_accents(text: str) -> str:
    text = text.replace("đ", "d").replace("Đ", "D")
    nfkd = unicodedata.normalize("NFKD", text)
    return "".join(ch for ch in nfkd if not unicodedata.combining(ch)).lower()


def classify_item_name(name: str) -> str:
    norm = _strip_accents(name)
    for category, keywords in CATEGORY_RULES:
        for kw in keywords:
            if kw in norm:
                return category
    return "Khác"


def _fix_ocr_price_typos(text: str) -> str:
    # Sửa lỗi OCR đọc nhầm 0 thành O/o ở cụm giá tiền cuối dòng (VD: 37,00O -> 37,000)
    return re.sub(r"(\d[.,\s]?)([Oo]{1,3})\b", lambda m: m.group(1) + "0" * len(m.group(2)), text)


def _parse_line_amount(text: str, receipt_total: Optional[int] = None) -> Tuple[str, int]:
    if re.search(r"\b0?\d{7,11}\b", text):
        return "", 0

    fixed = _fix_ocr_price_typos(text)
    matches = list(re.finditer(r"(?<!\d)(\d{1,3}(?:[.,]\s?\d{3})+|\d{4,8})(?!\d)", fixed))
    if not matches:
        return "", 0
    last = matches[-1]
    val = int(re.sub(r"[.,\s]", "", last.group(1)))

    if not (1000 <= val <= 50_000_000) or (val % 100 != 0):
        return "", 0
    if receipt_total and val > receipt_total:
        return "", 0

    name_part = fixed[:last.start()].strip(" -:*#.\t_")
    name_part = re.sub(r"\s+\d{1,3}[_\s]+\d{1,3}[.,]\d{1,3}\.?$", "", name_part)
    name_part = re.sub(r"\s+\d{1,3}[.,]\d{3}$", "", name_part)
    name_part = re.sub(r"\s+\d{1,2}$", "", name_part)
    name_part = re.sub(r"\s+\d+\s*[xX*]\s*[\d.,]*$", "", name_part)
    # Làm sạch ký tự nhiễu + số lượng ở đầu dòng (VD: "S| 4 ", "ie) ", "1 ", "10 ")
    name_part = re.sub(r"^(?:[A-Za-z]{1,2}[|)]\s*)?\d{1,2}[.,)\s]+", "", name_part)
    name_part = re.sub(r"^[A-Za-z]{1,2}[|)]\s+", "", name_part)
    name_part = re.sub(r"^[^A-Za-zÀ-ỹ0-9]+", "", name_part).strip(" -:*#.\t_")
    return name_part, val


def _classify_with_gemini(raw_text: str) -> List[Dict]:
    api_key = os.getenv("GEMINI_API_KEY", "").strip()
    if not api_key:
        return []
    prompt = (
        "Trích xuất danh sách các món hàng từ văn bản hóa đơn tiếng Việt sau và phân loại mỗi món "
        "vào ĐÚNG 1 trong các nhóm: Ăn uống, Sinh hoạt, Y tế, Đi lại, Học tập, Tiền điện, Tiền nước, "
        "Tiền nhà, Phí liên lạc, Khác. Bỏ qua địa chỉ, SĐT, dòng Tổng tiền, Khách đưa. "
        'Chỉ trả về JSON array dạng: [{"name":"Bánh mỳ","amount":20000,"category_name":"Ăn uống"}]. '
        "\n\nVăn bản hóa đơn:\n" + raw_text
    )
    url = f"https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={api_key}"
    body = json.dumps({
        "contents": [{"parts": [{"text": prompt}]}],
        "generationConfig": {"responseMimeType": "application/json", "temperature": 0.1},
    }).encode("utf-8")
    req = urllib.request.Request(url, data=body, headers={"Content-Type": "application/json"}, method="POST")
    try:
        with urllib.request.urlopen(req, timeout=8) as resp:
            data = json.loads(resp.read().decode("utf-8"))
            txt = data["candidates"][0]["content"]["parts"][0]["text"]
            parsed = json.loads(txt)
            valid = []
            for it in parsed:
                name = str(it.get("name", "")).strip()
                amt = int(it.get("amount", 0))
                cat = str(it.get("category_name", "Khác")).strip() or "Khác"
                if name and amt > 0:
                    valid.append({"name": name[:120], "amount": amt, "category_name": cat})
            return valid
    except Exception:
        return []


def extract_and_classify_items(raw_text: str, receipt_total: Optional[int] = None) -> Tuple[List[Dict], List[Dict]]:
    items = []

    if not items:
        lines = [ln.strip() for ln in raw_text.splitlines() if ln.strip()]
        for idx, line in enumerate(lines):
            if idx == 0:
                continue
            norm = _strip_accents(line)
            if any(kw in norm for kw in IGNORE_LINE_KEYWORDS):
                continue
            if re.match(r"^(dt|pt|tel|tong|khach|kha)\b", norm):
                continue
            if re.search(r"\b\d{1,2}[/.-]\d{1,2}[/.-](20)?\d{2}\b", line):
                continue
            name, amount = _parse_line_amount(line, receipt_total)
            if len(name) >= 3 and _strip_accents(name) not in IGNORE_EXACT_NAMES and re.search(r"[a-zA-ZÀ-ỹ]", name) and amount > 0:
                items.append({
                    "name": name[:120],
                    "amount": amount,
                    "category_name": classify_item_name(name),
                })

    summary_map: Dict[str, Dict] = {}
    for it in items:
        cat = it["category_name"]
        if cat not in summary_map:
            summary_map[cat] = {"category_name": cat, "total_amount": 0, "item_count": 0}
        summary_map[cat]["total_amount"] += int(it["amount"])
        summary_map[cat]["item_count"] += 1

    category_summary = sorted(summary_map.values(), key=lambda x: x["total_amount"], reverse=True)
    return items, category_summary
