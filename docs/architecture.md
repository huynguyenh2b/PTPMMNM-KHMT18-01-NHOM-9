# Kiến Trúc Hệ Thống — Sổ Chi Tiêu Đọc Hóa Đơn Từ Ảnh (FIT4111 Chủ đề 03)

## 1. Tổng quan kiến trúc

Hệ thống được thiết kế theo mô hình **2 dịch vụ tách biệt (Microservice nhẹ)** giao tiếp qua giao thức **HTTP/JSON** nội bộ và dùng chung tầng lưu trữ **MySQL**:

```text
[Trình duyệt (PC / Mobile)]
       │ HTTP (HTML, AJAX, Chart.js, CSV)
       ▼
[Web App PHP - app-php/ (127.0.0.1:8080)]
   ├── Kiểm tra tệp tải lên (MIME, dung lượng, đổi tên an toàn)
   ├── Bảo mật (CSRF Token, PDO Prepared Statements, chống CSV/Path Traversal)
   ├── Giao diện đối chiếu song song, Dashboard, Lịch chi tiêu, Xuất CSV
   │
   ├──► [MySQL Database]
   │       ├── categories (10 nhóm chi mặc định + tùy chỉnh)
   │       ├── receipt_uploads (ảnh nháp, trạng thái OCR, raw JSON)
   │       └── expenses (giao dịch đã xác nhận + Index idx_expenses_status_date_cat)
   │
   └──► HTTP POST /v1/ocr/receipt (multipart/form-data + request_uuid)
           ▼
[Dịch vụ AI/OCR Python - service-python/ (127.0.0.1:8000)]
   ├── Tiền xử lý ảnh (tự xoay EXIF, resize <= 1280px, nén JPEG)
   ├── Hybrid OCR:
   │      ├── Ưu tiên: Gemini Vision (đọc bố cục, tách món & phân loại nhóm)
   │      └── Dự phòng (Fallback): Tesseract OCR Offline (vie+eng) + Regex parser
   └── Trả kết quả JSON (fields, items, category_summary, confidence, model_version)
