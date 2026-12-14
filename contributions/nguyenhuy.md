# Phân Công & Minh Chứng Đóng Góp — Nhóm Trưởng

* **Vai trò:** Kiến trúc hệ thống, Cơ sở dữ liệu, Tích hợp API PHP↔Python, Vận hành Linux & Quản lý Release
* **Tiền tố nhánh Git:** `feat/db-...`, `feat/core-...`, `chore/...`, `docs/...`
* **Người review chéo PR:** Thành viên 1 hoặc Thành viên 2

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **NT-01** | Khởi tạo khung kho mã, `.gitignore`, `.env.example` và bộ `skills/` | `.gitignore`, `.env.example`, `skills/` | Không lọt `.env`, `vendor/`, `__pycache__/`; đầy đủ 6 bộ quy chuẩn kỹ thuật | `#1` | `#...` | Đang làm |
| **NT-02** | Thiết kế lược đồ CSDL & script Migration chạy từ CSDL rỗng | `database/migrations/001_init.sql` | Tạo sạch 3 bảng `categories`, `receipt_uploads`, `expenses` với khóa ngoại và ràng buộc `request_id UNIQUE` | `#2` | `#...` | Chưa làm |
| **NT-03** | Viết script Seed dữ liệu mẫu phục vụ ca demo bảo vệ | `database/seed/001_seed.sql` | Nạp danh mục mặc định và các khoản chi tháng 11 có tổng đúng `200.000 đ` | `#3` | `#...` | Chưa làm |
| **NT-04** | Chốt sơ đồ luồng dữ liệu & đặc tả hợp đồng API JSON | `docs/architecture.png`, `docs/api-contract.md` | Sơ đồ ghi rõ dữ liệu trên từng mũi tên; đặc tả đủ request/response và mã lỗi | `#4` | `#...` | Chưa làm |
| **NT-05** | Lập trình lớp gọi API Python có timeout & chống trùng lặp | `app-php/src/OcrClient.php` | Khi Python tắt/timeout: giữ ảnh, báo lỗi rõ, cho phép **Thử lại** cùng `request_id` hoặc **Nhập tay** | `#5` | `#...` | Chưa làm |
| **NT-06** | Viết bộ Shell Script tự động hóa trên Linux | `scripts/setup.sh`, `scripts/run.sh`, `scripts/test.sh` | Chạy chuẩn LF, dựng từ CSDL rỗng, khởi động Python trước PHP, chạy xanh toàn bộ test | `#6` | `#...` | Chưa làm |
| **NT-07** | Hoàn thiện `README.md` & đóng gói `GitHub Release v1.0.0` | `README.md`, Git Tag `v1.0.0` | Đầy đủ hướng dẫn cài đặt, bảng kết quả đánh giá mô hình và đính kèm `sample_export.csv` | `#7` | `#...` | Chưa làm |

---

## 2. Trách nhiệm điều phối & Chuẩn bị bảo vệ

* **Điều phối chung:** Tạo toàn bộ GitHub Issues cho 4 thành viên, phân nhãn, kiểm tra xung đột nhánh và review toàn bộ PR của phân hệ `service-python/`.
* **Kỹ năng sửa nóng khi bảo vệ:** Nắm vững quy tắc kiểm tra dữ liệu phía máy chủ (`server-side validation`) và cấu hình timeout kết nối giữa PHP và Python để điều chỉnh trực tiếp theo yêu cầu hội đồng.
