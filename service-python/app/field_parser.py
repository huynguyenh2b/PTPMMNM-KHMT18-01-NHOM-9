import re
from datetime import datetime
from typing import Dict, List, Optional, Tuple


TOTAL_KEYWORDS = (
    "tong cong", "tổng cộng", "tong tien", "tổng tiền",
    "thanh toan", "thanh toán", "tong thanh toan", "tổng thanh toán",
    "tong:", "tổng:", "tien mat", "tiền mặt",
    "total", "amount", "phai tra", "phải trả"
)


def _extract_store_name(lines: List[str]) -> Optional[str]:
    ignore_prefixes = ("hoa don", "hóa đơn", "phieu tinh tien", "phiếu tính tiền", "receipt")
    for line in lines[:6]:
        clean = re.sub(r"^[^A-Za-zÀ-ỹ0-9]+", "", line).strip(" -:*#|_=")
        # Bỏ qua dòng nhiễu quá ngắn hoặc ít hơn 3 chữ cái
        letters = re.findall(r"[A-Za-zÀ-ỹ]", clean)
        if len(clean) >= 4 and len(letters) >= 3 and not clean.lower().startswith(ignore_prefixes):
            if not re.fullmatch(r"[\d\s/.,:-]+", clean):
                return clean[:120]
    return None


def _extract_purchase_date(text: str) -> Optional[str]:
    # Hỗ trợ dd/mm/yyyy, yyyy-mm-dd và dd/mm/yy (VD: 27/01/20)
    patterns = [
        (r"\b(\d{1,2})[/.-](\d{1,2})[/.-](20\d{2})\b", "dmy4"),
        (r"\b(20\d{2})[/.-](\d{1,2})[/.-](\d{1,2})\b", "ymd4"),
        (r"\b(\d{1,2})[/.-](\d{1,2})[/.-](\d{2})\b", "dmy2"),
    ]
    for pattern, fmt in patterns:
        match = re.search(pattern, text)
        if not match:
            continue
        a, b, c = match.groups()
        try:
            if fmt == "dmy4":
                dt = datetime(int(c), int(b), int(a))
            elif fmt == "ymd4":
                dt = datetime(int(a), int(b), int(c))
            else:
                dt = datetime(2000 + int(c), int(b), int(a))
            return dt.strftime("%Y-%m-%d")
        except ValueError:
            continue
    return None


def _parse_vnd_numbers(line: str) -> List[int]:
    matches = re.findall(r"(?<!\d)(\d{1,3}(?:[.,]\d{3})+|\d{4,9})(?!\d)", line)
    values = []
    for m in matches:
        digits = re.sub(r"[.,]", "", m)
        val = int(digits)
        if 1000 <= val <= 500_000_000 and val % 100 == 0:
            values.append(val)
    return values


def _extract_total_amount(lines: List[str]) -> Optional[int]:
    for line in reversed(lines):
        low = line.lower()
        if any(kw in low for kw in TOTAL_KEYWORDS):
            nums = _parse_vnd_numbers(line)
            if nums:
                return max(nums)

    bottom_lines = lines[len(lines) // 2:]
    candidates = []
    for line in bottom_lines:
        candidates.extend(_parse_vnd_numbers(line))
    return max(candidates) if candidates else None


def parse_receipt_fields(raw_text: str, base_conf: float) -> Tuple[Dict, Dict[str, float], List[str]]:
    lines = [ln.strip() for ln in raw_text.splitlines() if ln.strip()]

    store_name = _extract_store_name(lines)
    purchase_date = _extract_purchase_date(raw_text)
    total_amount = _extract_total_amount(lines)

    fields = {
        "store_name": store_name,
        "purchase_date": purchase_date,
        "total_amount": total_amount,
    }
    missing_fields = [k for k, v in fields.items() if v is None]
    confidence = {
        k: (base_conf if v is not None else 0.0)
        for k, v in fields.items()
    }
    return fields, confidence, missing_fields
