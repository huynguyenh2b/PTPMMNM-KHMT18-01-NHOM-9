from typing import Dict, List, Optional
from pydantic import BaseModel


class ReceiptFields(BaseModel):
    store_name: Optional[str] = None
    purchase_date: Optional[str] = None  # YYYY-MM-DD
    total_amount: Optional[int] = None   # VND


class ReceiptItem(BaseModel):
    name: str
    amount: int
    category_name: str


class CategorySummaryItem(BaseModel):
    category_name: str
    total_amount: int
    item_count: int


class OcrSuccessResponse(BaseModel):
    request_uuid: str
    receipt_id: int
    fields: ReceiptFields
    confidence: Dict[str, float]
    missing_fields: List[str]
    items: List[ReceiptItem] = []
    category_summary: List[CategorySummaryItem] = []
    raw_text: str
    model_version: str
    processing_ms: int


class OcrErrorResponse(BaseModel):
    error_code: str
    message: str
    invalid_fields: List[str] = []
