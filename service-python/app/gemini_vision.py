import base64
import io
import json
import os
import re
import urllib.request
from pathlib import Path
from typing import Dict, List, Optional, Tuple
from PIL import Image, ImageOps

VALID_CATEGORIES = {
    "Ăn uống", "Đi lại", "Học tập", "Khác", "Sinh hoạt",
    "Tiền điện", "Tiền nước", "Tiền nhà", "Y tế", "Phí liên lạc",
}


def _load_gemini_key() -> str:
    key = os.getenv("GEMINI_API_KEY", "").strip()
    if key:
        return key
    env_path = Path(__file__).resolve().parents[2] / ".env"
    if env_path.exists():
        for line in env_path.read_text(encoding="utf-8", errors="ignore").splitlines():
            line = line.strip()
            if line.startswith("GEMINI_API_KEY="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return ""


def _optimize_image_for_vision(image_bytes: bytes, mime_type: str) -> Tuple[bytes, str]:
    try:
        img = Image.open(io.BytesIO(image_bytes))
        img = ImageOps.exif_transpose(img)
        if img.mode not in ("RGB", "L"):
            img = img.convert("RGB")
        elif img.mode == "L":
            img = img.convert("RGB")

        max_side = 1280
        w, h = img.size
        if max(w, h) > max_side:
            scale = max_side / float(max(w, h))
            img = img.resize((int(w * scale), int(h * scale)), Image.Resampling.LANCZOS)

        buf = io.BytesIO()
        img.save(buf, format="JPEG", quality=85, optimize=True)
        return buf.getvalue(), "image/jpeg"
    except Exception:
        return image_bytes, mime_type


def _clean_int(val) -> Optional[int]:
    if val is None:
        return None
    digits = re.sub(r"[^\d]", "", str(val))
    if not digits:
        return None
    num = int(digits)
    return num if num > 0 else None


def analyze_receipt_with_gemini(
    image_bytes: bytes, mime_type: str
) -> Optional[Tuple[Dict, Dict[str, float], List[str], List[Dict], List[Dict], str]]:
    api_key = _load_gemini_key()
    if not api_key:
        return None

    opt_bytes, opt_mime = _optimize_image_for_vision(image_bytes, mime_type)

    prompt = (
        "Bạn là hệ thống OCR hóa đơn tiếng Việt cực kỳ chính xác. Hãy đọc trực tiếp ảnh hóa đơn này "
        "và trả về ĐÚNG 1 JSON object (không markdown, không giải thích) theo cấu trúc:\n"
        "{\n"
        '  "store_name": "Tên cửa hàng (bỏ ký tự nhiễu, null nếu không có)",\n'
        '  "purchase_date": "YYYY-MM-DD (chuyển dd/mm/yy hoặc dd/mm/yyyy sang YYYY-MM-DD, null nếu không có)",\n'
        '  "total_amount": 157000,\n'
        '  "items": [\n'
        '    {"name": "Tên món ngắn gọn (bỏ số lượng và đơn giá)", "amount": 68000, "category_name": "Ăn uống"}\n'
        "  ]\n"
        "}\n"
        "Quy tắc bắt buộc:\n"
        "1. `amount` là THÀNH TIỀN (số nguyên VNĐ) của dòng món đó, KHÔNG lấy đơn giá hay số lượng.\n"
        "2. Tuyệt đối KHÔNG đưa dòng địa chỉ, SĐT, Tổng cộng, Tiền khách đưa, Tiền thối vào `items`.\n"
        "3. Tổng `amount` của tất cả `items` phải khớp với `total_amount` (trừ khi hóa đơn có giảm giá/VAT riêng).\n"
        "4. `category_name` CHỈ được chọn 1 trong 10 nhóm: "
        "Ăn uống, Đi lại, Học tập, Sinh hoạt, Tiền điện, Tiền nước, Tiền nhà, Y tế, Phí liên lạc, Khác."
    )

    b64_img = base64.b64encode(opt_bytes).decode("ascii")
    payload = {
        "contents": [{
            "parts": [
                {"text": prompt},
                {"inline_data": {"mime_type": opt_mime, "data": b64_img}},
            ]
        }],
        "generationConfig": {
            "responseMimeType": "application/json",
            "temperature": 0.1,
        },
    }

    url = f"https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key={api_key}"
    req = urllib.request.Request(
        url,
        data=json.dumps(payload).encode("utf-8"),
        headers={"Content-Type": "application/json"},
        method="POST",
    )

    try:
        with urllib.request.urlopen(req, timeout=20) as resp:
            data = json.loads(resp.read().decode("utf-8"))
        raw_json_text = data["candidates"][0]["content"]["parts"][0]["text"]
        parsed = json.loads(raw_json_text)
    except Exception as exc:
        print(f"[GeminiVision] Fallback -> Tesseract: {exc}", flush=True)
        return None

    store_name = parsed.get("store_name")
    store_name = str(store_name).strip()[:120] if store_name else None

    purchase_date = parsed.get("purchase_date")
    if purchase_date and re.fullmatch(r"\d{4}-\d{2}-\d{2}", str(purchase_date).strip()):
        purchase_date = str(purchase_date).strip()
    else:
        purchase_date = None

    total_amount = _clean_int(parsed.get("total_amount"))

    items: List[Dict] = []
    for it in parsed.get("items") or []:
        name = str(it.get("name", "")).strip()[:120]
        amt = _clean_int(it.get("amount"))
        cat = str(it.get("category_name", "Khác")).strip()
        if cat not in VALID_CATEGORIES:
            cat = "Khác"
        if name and amt:
            items.append({"name": name, "amount": amt, "category_name": cat})

    if total_amount is None and items:
        total_amount = sum(it["amount"] for it in items)

    fields = {
        "store_name": store_name,
        "purchase_date": purchase_date,
        "total_amount": total_amount,
    }
    missing_fields = [k for k, v in fields.items() if v is None]
    confidence = {k: (0.96 if v is not None else 0.0) for k, v in fields.items()}

    summary_map: Dict[str, Dict] = {}
    for it in items:
        c = it["category_name"]
        if c not in summary_map:
            summary_map[c] = {"category_name": c, "total_amount": 0, "item_count": 0}
        summary_map[c]["total_amount"] += it["amount"]
        summary_map[c]["item_count"] += 1
    category_summary = sorted(summary_map.values(), key=lambda x: x["total_amount"], reverse=True)

    return fields, confidence, missing_fields, items, category_summary, raw_json_text
