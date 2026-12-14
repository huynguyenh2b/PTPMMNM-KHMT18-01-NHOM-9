---
name: fit4111-security
description: Quy chuẩn bảo mật ứng dụng web PHP–Python, kiểm soát tệp ảnh tải lên, chống SQL Injection, quản lý bí mật môi trường và ẩn danh dữ liệu cá nhân (PII) trên bộ hóa đơn mẫu (FIT4111 — Đề tài 03).
---

# Quy Chuẩn Bảo Mật & An Toàn Dữ Liệu (`fit4111-security`)

Tài liệu này quy định các nguyên tắc bảo mật bắt buộc phải tuân thủ trên toàn bộ mã nguồn, tệp cấu hình và dữ liệu mẫu của kho `PTPMMNM-KHMT18-01-NHOM-9` trước khi công khai trên GitHub.

---

## 1. Bảo vệ dữ liệu cá nhân (PII) trên ảnh hóa đơn mẫu

Toàn bộ ảnh hóa đơn lưu trong `data/sample/receipts/` hoặc minh họa trong `README.md` đều được công khai trên GitHub, do đó **bắt buộc phải che mờ (blur hoặc phủ khối đen đặc)** các thông tin nhạy cảm sau trước khi commit:

* Họ tên khách hàng, số điện thoại, địa chỉ giao hàng cá nhân.
* Số thẻ ngân hàng (kể cả số thẻ đã che một phần), số tài khoản, mã chuẩn chi giao dịch ngân hàng.
* Mã QR thanh toán cá nhân, mã thành viên/khách hàng thân thiết gắn với danh tính thật.
* Chỉ giữ lại các thông tin phục vụ bài toán: **tên cửa hàng**, **ngày giờ mua**, **danh sách mặt hàng** và **tổng số tiền**.

---

## 2. Bảo mật tải tệp lên (`app-php/src/`, `app-php/public/uploads/`)

1. **Kiểm tra MIME Type thực tế:**
   * Không chỉ kiểm tra phần mở rộng tên tệp (`.jpg`, `.png`), bắt buộc đọc nội dung byte đầu tệp qua `finfo_file()` trên PHP và chỉ chấp nhận `image/jpeg`, `image/png`, `image/webp`.
2. **Giới hạn dung lượng tệp:**
   * Thiết lập giới hạn kích thước tối đa (ví dụ `MAX_UPLOAD_MB=5`) cả ở cấu hình PHP và logic kiểm tra trước khi chuyển sang dịch vụ Python.
3. **Đổi tên tệp an toàn:**
   * Tuyệt đối không lưu ảnh bằng tên gốc từ máy người dùng (tránh lỗi Path Traversal hoặc ghi đè tệp). Tạo tên tệp ngẫu nhiên bằng `bin2hex(random_bytes(16))` kèm đuôi mở rộng chuẩn hóa.
4. **Ngăn chặn thực thi mã trong thư mục lưu ảnh:**
   * Thư mục `app-php/public/uploads/` chỉ chứa dữ liệu tĩnh; bổ sung `.gitignore` để không đẩy ảnh thử nghiệm cá nhân của thành viên lên Git, đồng thời chặn thực thi kịch bản PHP bên trong thư mục này.

---

## 3. Bảo mật Cơ sở dữ liệu & Kiểm tra dữ liệu đầu vào

1. **Chống SQL Injection (100% Prepared Statements):**
   * Toàn bộ câu lệnh `SELECT`, `INSERT`, `UPDATE`, `DELETE` trong `app-php/src/` phải sử dụng **PDO Prepared Statements** (`$stmt = $pdo->prepare(...)` và `$stmt->execute([...])`).
   * Nghiêm cấm ghép nối trực tiếp biến người dùng nhập hoặc giá trị OCR trả về vào chuỗi SQL.
2. **Chống XSS (Cross-Site Scripting):**
   * Mọi dữ liệu hiển thị ra giao diện HTML (đặc biệt là `store_name` đọc từ ảnh hóa đơn hoặc người dùng nhập) phải được thoát ký tự qua `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
3. **Kiểm tra dữ liệu phía máy chủ (Server-side Validation):**
   * Không phụ thuộc vào thuộc tính `required` hoặc `type="number"` của HTML5. PHP phải kiểm tra lại toàn bộ dữ liệu trước khi lưu:
     * `amount`: Số nguyên/thực dương (`> 0`).
     * `expense_date`: Đúng định dạng ngày hợp lệ `YYYY-MM-DD`.
     * `category_id`: Phải tồn tại thực tế trong bảng `categories`.

---

## 4. Quản lý cấu hình & Bí mật môi trường

* **Tệp `.env`:** Chứa thông tin kết nối CSDL (`DB_USER`, `DB_PASS`) và địa chỉ dịch vụ nội bộ; bắt buộc khai báo trong `.gitignore` và **không bao giờ** xuất hiện trong lịch sử commit.
* **Tệp `.env.example`:** Chỉ chứa tên biến và giá trị mẫu rỗng/giả lập (`DB_PASS=change_me`) để nhóm khác sao chép khi cài đặt.
* **Cô lập dịch vụ Python:** Dịch vụ FastAPI (`service-python`) chỉ lắng nghe kết nối nội bộ (`127.0.0.1` hoặc mạng nội bộ container), không mở trực tiếp ra Internet công cộng khi triển khai thực tế.
