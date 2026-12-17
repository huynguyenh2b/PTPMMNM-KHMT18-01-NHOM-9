import re
from datetime import datetime
from typing import Dict, List, Optional, Tuple


TOTAL_KEYWORDS = (
    "tong cong", "tổng cộng", "tong tien", "tổng tiền",
    "thanh toan", "thanh toán", "tong thanh toan", "tổng thanh toán",
    "total", "amount", "phai tra", "phải trả"
)


def _extract_store_name(lines: List[str]) -> Optional[str]:
    ignore_prefixes = ("hoa don", "hóa đơn", "phieu tinh tien", "phiếu tính tiền", "receipt")
    for line in lines[:5]:
        clean = line.strip(" -:*#")
        if len(clean) >= 3 and not clean.lower().startswith(ignore_prefixes):
            if not re.fullmatch(r"[\d\s/.,:-]+", clean):
                return clean[:120]
    return None


def _extract_purchase_date(text: str) -> Optional[str]:
    # Hỗ trợ dd/mm/yyyy, dd-mm-yyyy, yyyy-mm-dd
    patterns = [
        (r"\b(\d{1,2})[/.-](\d{1,2})[/.-](20\d{2})\b", "dmy"),
        (r"\b(20\d{2})[/.-](\d{1,2})[/.-](\d{1,2})\b", "ymd"),
    ]
    for pattern, fmt in patterns:
        match = re.search(pattern, text)
        if not match:
            continue
        a, b, c = match.groups()
        try:
            if fmt == "dmy":
                dt = datetime(int(c), int(b), int(a))
            else:
                dt = datetime(int(a), int(b), int(c))
            return dt.strftime("%Y-%m-%d")
        except ValueError:
            continue
    return None


def _parse_vnd_numbers(line: str) -> List[int]:
    # Khớp số tiền kiểu 58.000, 58,000, 58000, 1.250.000
    matches = re.findall(r"(?<!\d)(\d{1,3}(?:[.,]\d{3})+|\d{4,9})(?!\d)", line)
    values = []
    for m in matches:
        digits = re.sub(r"[.,]", "", m)
        val = int(digits)
        if 1000 <= val <= 500_000_000:
            values.append(val)
    return values


def _extract_total_amount(lines: List[str]) -> Optional[int]:
    # Ưu tiên dòng chứa từ khóa tổng tiền (quét từ dưới lên)
    for line in reversed(lines):
        low = line.lower()
        if any(kw in low for kw in TOTAL_KEYWORDS):
            nums = _parse_vnd_numbers(line)
            if nums:
                return max(nums)

    # Dự phòng: lấy số tiền lớn nhất ở nửa dưới hóa đơn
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
