# Phân Công & Minh Chứng Đóng Góp — Thành Viên 2

* **Vai trò:** Lập trình Web Backend PHP, Nghiệp vụ Sổ chi tiêu, Xuất CSV & Kiểm thử tích hợp (`app-php/`)
* **Tiền tố nhánh Git:** `feat/php-...`, `fix/php-...`, `test/php-...`
* **Người review chéo PR:** Thành viên 3

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **TV2-01** | Xây dựng cấu trúc điều hướng & kết nối PDO an toàn | `app-php/public/index.php`, `app-php/src/Database.php`, `composer.json` | Sử dụng 100% PDO Prepared Statements, đọc cấu hình từ `.env` | `#14` | `#...` | Chưa làm |
| **TV2-02** | Xử lý tải ảnh an toàn & lưu bản ghi nháp OCR | `app-php/src/UploadService.php` | Kiểm tra MIME type qua `finfo_file()`, giới hạn dung lượng, đổi tên tệp ngẫu nhiên vào `uploads/` | `#15` | `#...` | Chưa làm |
| **TV2-03** | Nghiệp vụ quản lý nhóm chi & nhập khoản chi thủ công | `app-php/src/CategoryRepository.php`, `ExpenseRepository.php` | Tạo/xem nhóm chi; thêm khoản chi thủ công không cần ảnh | `#16` | `#...` | Chưa làm |
| **TV2-04** | Nghiệp vụ xác nhận lưu, sửa, xóa & tính tổng tức thời | `app-php/src/ExpenseRepository.php` | Chỉ cộng vào tổng tháng sau khi bấm **Xác nhận lưu**; sửa/xóa cập nhật tổng tháng và tổng nhóm ngay lập tức | `#17` | `#...` | Chưa làm |
| **TV2-05** | Xuất báo cáo Sổ chi tiêu CSV chuẩn UTF-8 BOM | `app-php/src/CsvExporter.php` | Xuất theo kỳ lọc, mở không lỗi font tiếng Việt trên Excel/Calc, tổng tiền khớp 100% với giao diện web | `#18` | `#...` | Chưa làm |
| **TV2-06** | Viết kiểm thử tích hợp mô phỏng ca demo bảo vệ | `app-php/tests/IntegrationDemoTest.php` | Kiểm thử tự động ca tháng 11: `200.000đ` + hóa đơn `58.000đ` (sửa từ `88.000đ`) = `258.000đ` | `#19` | `#...` | Chưa làm |

---

## 2. Trách nhiệm phối hợp & Chuẩn bị bảo vệ

* **Phối hợp liên phân hệ:** Review chéo toàn bộ PR giao diện của Thành viên 3 và thống nhất biến dữ liệu truyền từ Controller sang các tệp giao diện trong `app-php/templates/`.
* **Kỹ năng sửa nóng khi bảo vệ:** Nắm vững truy vấn SQL tổng hợp theo tháng/nhóm và logic định dạng cột xuất CSV để xử lý nhanh các yêu cầu lọc hoặc bổ sung cột khi giảng viên yêu cầu.
