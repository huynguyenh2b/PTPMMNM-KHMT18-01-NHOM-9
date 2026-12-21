# Phân Công & Minh Chứng Đóng Góp — Nhóm Trưởng (Nguyễn Huy)

* **Vai trò:** Kiến trúc hệ thống, Cơ sở dữ liệu MySQL, Tích hợp API PHP↔Python, Vận hành Linux & Quản lý Release
* **Tiền tố nhánh Git:** `feat/db-...`, `feat/core-...`, `chore/...`, `docs/...`
* **Người review chéo PR:** Cao Nguyên (TV1) hoặc Hoàng Diễm (TV2)

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **NT-01** | Khởi tạo kho mã, `.gitignore`, `.env.example`, `CONTRIBUTING.md` & `skills/` | `.gitignore`, `.env.example`, `CONTRIBUTING.md`, `skills/` | Không lọt `.env`, `.venv/`, ảnh trong `uploads/`; đủ tài liệu quy chuẩn nhóm | `#1` | `#...` | Hoàn thành |
| **NT-02** | Thiết kế lược đồ CSDL, Migration & đánh Index tối ưu truy vấn | `database/migrations/`, Index `idx_expenses_status_date_cat` | Dựng sạch bảng `categories`, `receipt_uploads`, `expenses` từ CSDL rỗng; có khóa ngoại và ràng buộc chống trùng | `#2` | `#...` | Hoàn thành |
| **NT-03** | Viết script Seed dữ liệu mẫu phục vụ ca demo bảo vệ | `database/seed/001_seed.sql`, `scripts/generate_sample_data.py` | Nạp đủ 10 nhóm chi mặc định và dữ liệu mẫu phục vụ kịch bản demo `200.000đ + 58.000đ = 258.000đ` | `#3` | `#...` | Hoàn thành |
| **NT-04** | Chốt tài liệu kiến trúc & đặc tả hợp đồng API JSON PHP↔Python | `docs/architecture.md`, `docs/api-contract.md` | Mô tả rõ luồng Human-in-the-loop, request/response `POST /v1/ocr/receipt` và mã lỗi `400/422/500` | `#4` | `#...` | Hoàn thành |
| **NT-05** | Lập trình `OcrClient.php` có timeout & cơ chế thử lại an toàn | `app-php/src/OcrClient.php` | Khi Python tắt/timeout: giữ ảnh, báo lỗi rõ, cho phép **Thử lại** hoặc **Nhập tay** không sập trang | `#5` | `#...` | Hoàn thành |
| **NT-06** | Viết bộ Shell Script tự động hóa trên Ubuntu/WSL2 | `scripts/setup.sh`, `seed.sh`, `run.sh`, `test.sh` | Chạy chuẩn LF, khởi động Python (8000) trước PHP (8080), chạy xanh toàn bộ test | `#6` | `#...` | Hoàn thành |
| **NT-07** | Hoàn thiện `README.md`, quản lý nhánh `main` & phát hành `v1.0.0` | `README.md`, Git Tag / Release `v1.0.0` | Đầy đủ hướng dẫn cài đặt máy trắng, đánh giá CORD và kiểm chứng xuất CSV | `#7` | `#...` | Đang hoàn thiện |

---

## 2. Trách nhiệm điều phối & Chuẩn bị bảo vệ

* **Điều phối chung:** Quản lý GitHub Issues/PR, rà soát bảo mật kho mã (không lộ `GEMINI_API_KEY`) và review chéo toàn bộ PR của phân hệ `service-python/`.
* **Kỹ năng vấn đáp & sửa nóng:** Nắm vững luồng giao tiếp HTTP/JSON PHP↔Python, cấu trúc bảng & Index MySQL và các script vận hành trên Linux/WSL2.
