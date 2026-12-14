---
name: fit4111-guidelines
description: Quy chuẩn kiến trúc tổng thể, luồng dữ liệu tách dịch vụ PHP–Python, quy tắc toàn vẹn nghiệp vụ sổ chi tiêu và hệ thống tài liệu tham chiếu cho Đề tài 03 (FIT4111).
---

# Quy Chuẩn Kiến Trúc & Nghiệp Vụ Cốt Lõi (FIT4111 — Đề tài 03)

Tài liệu này đóng vai trò điểm quy chiếu trung tâm cho toàn bộ dự án **Xây dựng sổ chi tiêu đọc hóa đơn từ ảnh** (`PTPMMNM-KHMT18-01-NHOM-9`). Mọi tính năng mới hoặc chỉnh sửa đều phải tuân thủ đúng kiến trúc và ràng buộc nghiệp vụ dưới đây.

---

## 1. Kiến trúc tách dịch vụ (Decoupled Architecture)

Hệ thống chia làm 2 dịch vụ độc lập giao tiếp qua giao thức **HTTP/JSON**:

1. **Ứng dụng Web PHP (`app-php/`):**
   * Đóng vai trò giao diện người dùng (Server-side Rendering + Responsive CSS/JS) và tầng điều phối nghiệp vụ.
   * Tiếp nhận ảnh hóa đơn từ trình duyệt, kiểm tra định dạng/dung lượng tệp, lưu tệp gốc vào `app-php/public/uploads/` và gọi API sang dịch vụ Python.
   * Quản lý toàn bộ thao tác CRUD với cơ sở dữ liệu quan hệ (`categories`, `receipt_uploads`, `expenses`) thông qua PDO Prepared Statements.
   * Tính toán tổng chi tiêu theo tháng, tổng theo từng nhóm chi và xuất tệp báo cáo CSV chuẩn UTF-8 BOM.
2. **Dịch vụ AI OCR Python (`service-python/`):**
   * Cung cấp REST API (`POST /v1/ocr/receipt`) xây dựng bằng FastAPI.
   * Thực hiện tiền xử lý ảnh (xoay thẳng, cân bằng sáng/tương phản), nhận dạng ký tự tiếng Việt và bóc tách 3 trường: `store_name`, `purchase_date`, `total_amount`.
   * Không kết nối trực tiếp tới CSDL chính; chỉ xử lý ảnh đầu vào và trả về JSON kèm trạng thái từng trường (`valid`, `missing`, `invalid_format`) cùng `model_version`.

---

## 2. Ràng buộc toàn vẹn nghiệp vụ (Business Rules)

* **Nguyên tắc xác nhận hai bước (Draft $\rightarrow$ Confirmed):**
  * Kết quả trả về từ Python chỉ được lưu ở trạng thái nháp (`receipt_uploads`) để hiển thị lên màn hình đối chiếu song song.
  * **Tuyệt đối không cộng tiền** vào tổng chi tiêu tháng hoặc tổng nhóm chi khi giao dịch chưa được người dùng bấm **Xác nhận lưu**.
* **Cập nhật tức thời (Real-time Consistency):**
  * Khi người dùng xác nhận lưu khoản chi mới, sửa số tiền của khoản chi cũ hoặc xóa một giao dịch, tổng chi tiêu tháng và tổng từng nhóm chi phải phản ánh số liệu mới ngay lập tức.
* **Chống trùng lặp khi thử lại (Idempotency):**
  * Mỗi lần tải ảnh lên được gắn một mã `request_id` duy nhất. Khi dịch vụ Python gặp lỗi hoặc quá thời gian chờ (`timeout`) và người dùng bấm **Thử lại**, PHP phải gửi lại đúng `request_id` đó để cập nhật bản ghi nháp hiện có, không tạo bản ghi mới.
* **Khớp số liệu tuyệt đối khi xuất CSV:**
  * Tổng cột số tiền trong tệp CSV xuất theo kỳ lọc phải bằng chính xác 100% tổng chi tiêu hiển thị trên giao diện web của kỳ đó.

---

## 3. Tài liệu chi tiết & Kịch bản mở rộng

* **Đặc tả giao tiếp API JSON PHP ↔ Python:** Xem tại `docs/api-contract.md`.
* **Sơ đồ luồng dữ liệu hệ thống:** Xem tại `docs/architecture.png`.
* **Lược đồ khởi tạo CSDL & dữ liệu mẫu:** Xem tại `database/migrations/001_init.sql` và `database/seed/001_seed.sql`.
* **Kịch bản kiểm thử bảo vệ & lỗi mạng:** Xem tại `skills/fit4111-guidelines/guidelines/demo-test-cases.md`.
* **Quy chuẩn viết Shell Script vận hành Linux:** Xem tại `skills/fit4111-guidelines/guidelines/linux-scripts.md`.
* **Quy ước đặt tên mã nguồn & mở rộng skill:** Xem tại `skills/fit4111-guidelines/AUTHORING.md`.
