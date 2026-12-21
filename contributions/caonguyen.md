# Phân Công & Minh Chứng Đóng Góp — Thành Viên 1 (Cao Nguyên)

* **Vai trò:** Dịch vụ AI/OCR tiếng Việt, Tách món & Phân loại chi tiêu (`service-python/`)
* **Tiền tố nhánh Git:** `feat/ocr-...`, `fix/ocr-...`, `test/ocr-...`
* **Người review chéo PR:** Nguyễn Huy (Nhóm trưởng)

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **TV1-01** | Khởi tạo dịch vụ FastAPI, Schema JSON & endpoint `/health` | `service-python/app/main.py`, `schemas.py`, `requirements.txt` | Chạy ổn định trên cổng `8000`, có `GET /health` và `POST /v1/ocr/receipt` tương thích Python 3.14 | `#8` | `#...` | Hoàn thành |
| **TV1-02** | Xây dựng tiền xử lý & tối ưu ảnh hóa đơn | `service-python/app/preprocess.py`, `gemini_vision.py` | Tự xoay chiều EXIF, resize tối đa `1280px`, nén JPEG `85%` để tăng tốc API và cải thiện độ nét | `#9` | `#...` | Hoàn thành |
| **TV1-03** | Tích hợp Hybrid OCR (**Gemini 3.5 Flash Lite** + **Tesseract Offline**) | `service-python/app/gemini_vision.py`, `ocr_engine.py` | Ưu tiên Gemini Vision khi có key; tự động dự phòng sang Tesseract (`vie+eng`) khi mất mạng/lỗi API, trả kèm `model_version` | `#10` | `#...` | Hoàn thành |
| **TV1-04** | Bóc tách 3 trường dữ liệu & xử lý định dạng tiền Việt | `service-python/app/field_parser.py` | Tách đúng `store_name`, `purchase_date` (`YYYY-MM-DD`), `total_amount` (loại bỏ tiền khách đưa/tiền thối) | `#11` | `#...` | Hoàn thành |
| **TV1-05** | Xây dựng bộ tách từng món & tự phân loại 10 nhóm chi tiêu | `service-python/app/item_classifier.py`, `gemini_vision.py` | Trả danh sách `items` (tên món, thành tiền, nhóm chi) và `category_summary` khớp tổng hóa đơn | `#12` | `#...` | Hoàn thành |
| **TV1-06** | Kiểm thử đơn vị & kiểm thử API dịch vụ Python | `service-python/tests/` | Kiểm thử đủ ca ảnh hợp lệ, ca thiếu trường, ca sai định dạng file (`400`/`422`) không gây lỗi `500` | `#13` | `#...` | Hoàn thành |

---

## 2. Trách nhiệm phối hợp & Chuẩn bị bảo vệ

* **Phối hợp liên phân hệ:** Đồng bộ định dạng JSON trả về (`fields`, `items`, `category_summary`, `model_version`) với `OcrClient.php` của Nhóm trưởng và hỗ trợ Anh Tú chạy đánh giá độ chính xác.
* **Kỹ năng vấn đáp & sửa nóng:** Nắm chắc cơ chế fallback Gemini ↔ Tesseract, prompt trích xuất JSON và các biểu thức Regex trong `field_parser.py` để tinh chỉnh trực tiếp nếu gặp mẫu hóa đơn mới.
