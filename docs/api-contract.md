
---

### 2. Tệp `docs/api-contract.md`

```markdown
# Đặc Tả Hợp Đồng API HTTP/JSON (PHP ↔ Python OCR)

Tài liệu này quy định chuẩn giao tiếp giữa ứng dụng Web PHP (`app-php/src/OcrClient.php`) và dịch vụ nhận dạng hóa đơn Python FastAPI (`service-python/app/main.py`).

* **Base URL mặc định (local):** `http://127.0.0.1:8000`
* **Tài liệu tương tác Swagger UI:** `http://127.0.0.1:8000/docs`

---

## 1. Kiểm tra trạng thái dịch vụ (Health Check)

* **Endpoint:** `GET /health`
* **Mục đích:** Kiểm tra dịch vụ Python đã khởi động sẵn sàng trước khi nhận yêu cầu OCR.
* **Phản hồi thành công (`HTTP 200 OK`):**

```json
{
  "status": "ok",
  "service": "receipt-ocr-service",
  "gemini_enabled": true
}
