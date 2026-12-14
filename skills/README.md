# Hệ Thống Kỹ Năng & Quy Chuẩn Kỹ Thuật Dự Án (`skills/`)

Thư mục này tập hợp các bộ quy chuẩn phát triển, kiểm thử, bảo mật và phối hợp nhóm dành cho đồ án **Đề tài 03: Xây dựng sổ chi tiêu đọc hóa đơn từ ảnh** (`PTPMMNM-KHMT18-01-NHOM-9` — Học phần **FIT4111**).

---

## 1. Danh mục các gói kỹ năng trong thư mục

| Thư mục Skill | Tệp chính & Tài liệu phụ trợ | Phạm vi áp dụng & Vai trò |
| :--- | :--- | :--- |
| **`fit4111-guidelines`** | `SKILL.md`<br>`AUTHORING.md`<br>`guidelines/demo-test-cases.md`<br>`guidelines/linux-scripts.md` | Quy chuẩn kiến trúc tách dịch vụ PHP–Python, ràng buộc toàn vẹn nghiệp vụ, kịch bản bảo vệ (`200.000đ + 58.000đ = 258.000đ`), quy tắc đặt tên mã và chuẩn viết script `.sh` trên Linux. |
| **`fit4111-ocr-pipeline`** | `SKILL.md`<br>`cord-evaluation.md` | Quy chuẩn dịch vụ FastAPI OCR tiếng Việt, tiền xử lý ảnh, bóc tách 3 trường (`store_name`, `purchase_date`, `total_amount`), gắn nhãn chuẩn **CORD** và đo độ chính xác từng trường. |
| **`fit4111-web-guidelines`** | `SKILL.md` | Quy chuẩn giao diện responsive (máy tính xếp ngang 2 cột, điện thoại xếp dọc 1 cột), nhãn `<label>` truy cập bàn phím, báo lỗi trực quan ngay cạnh ô sai và xuất báo cáo CSV chuẩn **UTF-8 BOM**. |
| **`fit4111-security`** | `SKILL.md` | Quy chuẩn ẩn danh thông tin cá nhân (PII) trên ảnh hóa đơn mẫu, kiểm tra MIME type tệp tải lên, chống SQL Injection (100% PDO Prepared Statements), chống XSS và quản lý `.env`. |
| **`fit4111-git`** | `SKILL.md` | Quy trình tạo GitHub Issue, quy tắc đặt tên nhánh (`feat/...`, `fix/...`), chuẩn thông điệp commit, mở Pull Request và đóng gói bàn giao `GitHub Release`. |
| **`fit4111-review`** | `SKILL.md` | Danh sách kiểm tra (checklist) bắt buộc khi duyệt chéo Pull Request giữa 4 thành viên trước khi gộp mã vào nhánh `main`. |

---

## 2. Hướng dẫn sử dụng cho thành viên & trợ lý AI

* **Khi bắt đầu nhiệm vụ mới:** Đọc tệp `SKILL.md` của phân hệ tương ứng trước khi viết mã (ví dụ: thành viên làm Python đọc `fit4111-ocr-pipeline/SKILL.md`, thành viên làm giao diện đọc `fit4111-web-guidelines/SKILL.md`).
* **Khi mở hoặc duyệt Pull Request:** Đối chiếu toàn bộ thay đổi với `fit4111-git/SKILL.md`, `fit4111-review/SKILL.md` và `fit4111-security/SKILL.md` trước khi bấm **Approve**.
* **Khi sử dụng công cụ AI hỗ trợ lập trình (Cursor, GitHub Copilot, Gemini, Claude...):** Chỉ định AI đọc trực tiếp các tệp `SKILL.md` liên quan trong thư mục `skills/` để sinh mã đúng chuẩn kiến trúc, hợp đồng JSON và quy ước đặt tên của nhóm.
* **Khi mở rộng quy chuẩn mới:** Thực hiện theo hướng dẫn tại `fit4111-guidelines/AUTHORING.md` và cập nhật lại bảng danh mục trong tệp này.
