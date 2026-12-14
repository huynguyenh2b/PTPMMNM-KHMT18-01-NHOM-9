# Phân Công & Minh Chứng Đóng Góp — Thành Viên 1

* **Vai trò:** Dịch vụ AI OCR & Bóc tách thông tin hóa đơn tiếng Việt (`service-python/`)
* **Tiền tố nhánh Git:** `feat/ocr-...`, `fix/ocr-...`, `test/ocr-...`
* **Người review chéo PR:** Nhóm trưởng

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **TV1-01** | Khởi tạo dịch vụ FastAPI & endpoint kiểm tra sức khỏe | `service-python/app/main.py`, `requirements.txt` | Chạy ổn định trên cổng cấu hình, có `GET /health` và `POST /v1/ocr/receipt` | `#8` | `#...` | Chưa làm |
| **TV1-02** | Xây dựng module tiền xử lý ảnh hóa đơn | `service-python/app/preprocessor.py` | Chuyển thang xám, khử nhiễu, cân bằng tương phản và chỉnh nghiêng nhẹ bằng OpenCV/Pillow | `#9` | `#...` | Chưa làm |
| **TV1-03** | Tích hợp bộ nhận dạng ký tự quang học tiếng Việt | `service-python/app/ocr_engine.py` | Đọc chính xác văn bản tiếng Việt có dấu trên hóa đơn bán lẻ kèm tọa độ dòng | `#10` | `#...` | Chưa làm |
| **TV1-04** | Bóc tách 3 trường dữ liệu & xử lý định dạng tiền Việt | `service-python/app/extractor.py` | Tách đúng `store_name`, `purchase_date` (`YYYY-MM-DD`), `total_amount` (loại bỏ dòng tiền khách đưa/tiền thừa) | `#11` | `#...` | Chưa làm |
| **TV1-05** | Phát hiện trường thiếu/sai định dạng & trả kèm `model_version` | `service-python/app/extractor.py`, `main.py` | Gắn cờ `missing` hoặc `invalid_format` vào `missing_or_invalid`, không làm sập API (HTTP 500) | `#12` | `#...` | Chưa làm |
| **TV1-06** | Viết bộ kiểm thử đơn vị (Unit Tests) cho dịch vụ Python | `service-python/tests/test_extractor.py` | Kiểm thử đủ ca hóa đơn chuẩn, ca có tiền thừa, ca ảnh mờ thiếu ngày và ca sai định dạng | `#13` | `#...` | Chưa làm |

---

## 2. Trách nhiệm phối hợp & Chuẩn bị bảo vệ

* **Phối hợp liên phân hệ:** Đồng bộ định dạng JSON đầu ra với `OcrClient.php` của Nhóm trưởng và cung cấp hàm chạy đánh giá cho Thành viên 3 đo độ chính xác trên tập `data/sample/`.
* **Kỹ năng sửa nóng khi bảo vệ:** Nắm chắc biểu thức chính quy (Regex) và từ khóa lọc dòng tổng tiền (`TỔNG CỘNG`, `THÀNH TIỀN`) để điều chỉnh ngưỡng nhận dạng ngay tại chỗ nếu hóa đơn thử nghiệm có từ khóa mới.
