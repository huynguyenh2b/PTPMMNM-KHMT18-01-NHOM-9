# Quy Chuẩn Viết Mã, Đặt Tên & Mở Rộng Kỹ Năng (`AUTHORING.md`)

Tài liệu này quy định quy ước lập trình thống nhất giữa các thành viên trên cả hai phân hệ PHP và Python, đồng thời hướng dẫn cách bổ sung quy chuẩn mới vào thư mục `skills/` của kho `PTPMMNM-KHMT18-01-NHOM-9`.

---

## 1. Quy ước đặt tên trong mã nguồn

### A. Dịch vụ Python (`service-python/`) — Chuẩn PEP 8
* **Thư mục & tệp:** `snake_case` (ví dụ: `ocr_engine.py`, `field_extractor.py`, `image_preprocessor.py`).
* **Hàm & biến:** `snake_case` (ví dụ: `extract_total_amount()`, `normalized_date`).
* **Lớp & Schema Pydantic:** `PascalCase` (ví dụ: `ReceiptOcrResponse`, `FieldExtractionResult`).
* **Hằng số:** `UPPER_SNAKE_CASE` (ví dụ: `MAX_IMAGE_WIDTH`, `MODEL_VERSION`).
* **Kiểu dữ liệu (Type Hints):** Bắt buộc khai báo kiểu đầu vào và đầu ra cho mọi hàm xử lý chính và endpoint FastAPI.

### B. Ứng dụng Web PHP (`app-php/`) — Chuẩn PSR-12
* **Lớp (Class):** `PascalCase`, trùng tên tệp (ví dụ: `OcrClient.php`, `ExpenseRepository.php`, `CsvExporter.php`).
* **Phương thức & biến:** `camelCase` (ví dụ: `parseReceipt()`, `requestId`, `totalAmount`).
* **Khóa mảng JSON / Cột CSDL:** `snake_case` để đồng bộ trực tiếp với JSON từ Python và bảng SQL (`store_name`, `purchase_date`, `total_amount`, `category_id`).
* **Tệp giao diện (`app-php/templates/`):** `kebab-case` (ví dụ: `receipt-review.php`, `expense-list.php`, `layout-header.php`).

### C. Cơ sở dữ liệu (`database/`)
* **Tên bảng:** `snake_case` số nhiều (`categories`, `receipt_uploads`, `expenses`).
* **Tên tệp Migration & Seed:** Đánh số thứ tự 3 chữ số kèm mô tả ngắn (`001_init.sql`, `001_seed.sql`).
* **Định dạng lưu trữ chuẩn:**
  * Ngày tháng: `DATE` chuẩn ISO `YYYY-MM-DD`.
  * Số tiền: Số nguyên `BIGINT` hoặc `DECIMAL(12,0)` tính theo đơn vị VNĐ (ví dụ `58000`), không lưu chuỗi có chữ `"đ"` hoặc dấu chấm trong CSDL.

---

## 2. Nguyên tắc tổ chức tài liệu & Tránh trùng lặp (Single Source of Truth)

1. **Phân tách vai trò giữa `docs/` và `skills/`:**
   * Thư mục `docs/` chứa **đặc tả kỹ thuật chi tiết** (`architecture.png`, `api-contract.md`, `licenses-and-data.md`).
   * Thư mục `skills/` chỉ chứa **quy tắc thực thi và danh sách kiểm tra (checklist)** để AI và thành viên tuân thủ khi viết mã hoặc review; không sao chép lại toàn bộ bảng mô tả từ `docs/`.
2. **Không hardcode cấu hình:**
   * Mọi thông số môi trường (`DB_HOST`, `DB_NAME`, `PYTHON_SERVICE_URL`, `PYTHON_TIMEOUT`, `MAX_UPLOAD_MB`) phải đọc từ biến môi trường (`.env`) và có khai báo mẫu trong `.env.example`.

---

## 3. Cách tạo hoặc cập nhật một thư mục Skill mới trong `skills/`

Khi cần bổ sung quy chuẩn mới cho dự án, thành viên thực hiện theo đúng cấu trúc chuẩn Agent Skills:

1. **Đặt tên thư mục:** Dùng tiền tố `fit4111-` viết thường, nối bằng dấu gạch ngang (ví dụ: `fit4111-ocr-pipeline`).
2. **Tạo tệp bắt buộc `SKILL.md`:** Nằm trực tiếp trong thư mục vừa tạo, bắt đầu bằng khối metadata YAML có trường `name` **trùng khớp 100%** với tên thư mục:
   ```markdown
   ---
   name: fit4111-ten-ky-nang
   description: Mô tả ngắn gọn phạm vi áp dụng và điều kiện kích hoạt kỹ năng này.
   ---
