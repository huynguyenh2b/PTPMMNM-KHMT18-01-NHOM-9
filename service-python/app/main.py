import time
from fastapi import FastAPI, File, Form, UploadFile
from fastapi.responses import JSONResponse

from app.field_parser import parse_receipt_fields
from app.ocr_engine import MODEL_VERSION, run_ocr
from app.preprocess import preprocess_receipt_image
from app.schemas import OcrErrorResponse, OcrSuccessResponse, ReceiptFields

app = FastAPI(title="FIT4111 Topic 03 - Receipt OCR Service", version="1.0.0")

ALLOWED_MIME = {"image/jpeg", "image/png", "image/webp"}


@app.get("/health")
def health_check():
    return {"status": "ok", "model_version": MODEL_VERSION}


@app.post("/v1/ocr/receipt", response_model=OcrSuccessResponse)
async def ocr_receipt(
    request_uuid: str = Form(...),
    receipt_id: int = Form(...),
    image: UploadFile = File(...),
):
    start = time.perf_counter()

    if image.content_type not in ALLOWED_MIME:
        err = OcrErrorResponse(
            error_code="INVALID_FILE_TYPE",
            message="Chỉ hỗ trợ ảnh định dạng JPEG, PNG hoặc WEBP.",
            invalid_fields=["image"],
        )
        return JSONResponse(status_code=400, content=err.model_dump())

    image_bytes = await image.read()
    if not image_bytes:
        err = OcrErrorResponse(
            error_code="EMPTY_FILE",
            message="Tệp ảnh tải lên bị rỗng.",
            invalid_fields=["image"],
        )
        return JSONResponse(status_code=400, content=err.model_dump())

    try:
        processed = preprocess_receipt_image(image_bytes)
        raw_text, avg_conf = run_ocr(processed)
    except Exception as exc:
        err = OcrErrorResponse(
            error_code="UNREADABLE_IMAGE",
            message=f"Không thể đọc ảnh hóa đơn: {exc}",
            invalid_fields=["store_name", "purchase_date", "total_amount"],
        )
        return JSONResponse(status_code=422, content=err.model_dump())

    fields_dict, confidence, missing_fields = parse_receipt_fields(raw_text, avg_conf)
    elapsed_ms = int((time.perf_counter() - start) * 1000)

    return OcrSuccessResponse(
        request_uuid=request_uuid,
        receipt_id=receipt_id,
        fields=ReceiptFields(**fields_dict),
        confidence=confidence,
        missing_fields=missing_fields,
        raw_text=raw_text,
        model_version=MODEL_VERSION,
        processing_ms=elapsed_ms,
    )
