# Phân Công & Minh Chứng Đóng Góp — Thành Viên 2 (Hoàng Diễm)

* **Vai trò:** Backend PHP, Nghiệp vụ Sổ chi tiêu, Thống kê, Bảo mật & Xuất CSV (`app-php/`)
* **Tiền tố nhánh Git:** `feat/php-...`, `fix/php-...`, `test/php-...`
* **Người review chéo PR:** Anh Tú (TV3)

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **TV2-01** | Xây dựng điều hướng, cấu hình `.env` & kết nối PDO an toàn | `app-php/public/index.php`, `app-php/src/Config.php`, `Database.php` | 100% truy vấn dùng `PDO Prepared Statements`, đọc cấu hình linh hoạt từ `.env` | `#14` | `#...` | Hoàn thành |
| **TV2-02** | Xử lý tải ảnh & phục vụ ảnh hóa đơn an toàn | `app-php/public/index.php`, `app-php/public/image.php` | Kiểm tra MIME thực, đổi tên ngẫu nhiên, chặn Path Traversal khi đọc ảnh từ `storage/uploads/` | `#15` | `#...` | Hoàn thành |
| **TV2-03** | Nghiệp vụ danh mục, nhập thủ công & xác nhận lưu tách món | `app-php/src/CategoryRepository.php`, `ExpenseRepository.php` | Chỉ cộng vào sổ sau khi bấm **Xác nhận lưu**; bọc MySQL Transaction khi lưu nhiều món tách; kiểm tra khớp tổng tiền phía server | `#16` | `#...` | Hoàn thành |
| **TV2-04** | Truy vấn lọc nâng cao, sửa/xóa & thống kê xu hướng 6 tháng | `app-php/src/ExpenseRepository.php` | Lọc theo từ khóa/nhóm/tháng/năm; hàm `summaryByMonth()` và `trendByMonths()` cập nhật tức thời | `#17` | `#...` | Hoàn thành |
| **TV2-05** | Bảo mật CSRF Token & Xuất CSV chuẩn UTF-8 BOM chống Injection | `app-php/public/index.php`, `app-php/src/CsvExporter.php` | Gắn & xác thực `csrf_token` trên mọi form `POST`; chèn `'` trước ô bắt đầu bằng `=`, `+`, `-`, `@` khi xuất CSV | `#18` | `#...` | Hoàn thành |
| **TV2-06** | Kiểm thử tích hợp luồng nghiệp vụ bảo vệ (`258.000đ`) | `scripts/test.sh` (luồng tích hợp PHP–Python–MySQL) | Tự động kiểm chứng ca `200.000đ` + hóa đơn sửa `88.000đ -> 58.000đ` = `258.000đ` khớp giao diện & CSV | `#19` | `#...` | Hoàn thành |

---

## 2. Trách nhiệm phối hợp & Chuẩn bị bảo vệ

* **Phối hợp liên phân hệ:** Review chéo toàn bộ PR giao diện của Anh Tú và thống nhất biến dữ liệu truyền từ `index.php` sang `app-php/templates/`.
* **Kỹ năng vấn đáp & sửa nóng:** Nắm vững truy vấn SQL tổng hợp, cơ chế MySQL Transaction, kiểm tra CSRF và định dạng xuất CSV để bổ sung bộ lọc hoặc cột dữ liệu khi giảng viên yêu cầu.
