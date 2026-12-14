# PTPMMNM-KHMT18-01-NHOM-9
PTPMMNM-KHMT18-01-NHOM-9
# Business Internship — Đề tài 3: Sổ chi tiêu đọc hóa đơn từ ảnh

Nền tảng ERP thực hành cho học phần Hội nhập và Quản trị phần mềm Doanh nghiệp,
xây dựng trên **Odoo 20 Community**.

> **Đề tài số 3**: Xây dựng module đọc hóa đơn từ ảnh, tự động điền vào biểu mẫu
> chi phí của Odoo, hình thành sổ chi tiêu có thể theo dõi và phê duyệt.

**Khoa Công nghệ thông tin · Trường Đại học Đại Nam · AIoTLab**

---

##  Mô tả đề tài

Nhập chi phí thủ công từ hóa đơn giấy thường mất thời gian và dễ sai sót
(ví dụ nhập nhầm số tiền, bỏ sót thuế). Module `ttdn_expense_ocr` giải quyết
vấn đề đó bằng cách cho phép người dùng **tải ảnh hóa đơn lên**, sau đó tự động
trích xuất các thông tin quan trọng (nhà cung cấp, ngày, số tiền, thuế) và điền
vào biểu mẫu chi phí. Kết quả là một sổ chi tiêu có thể theo dõi, phê duyệt và
hạch toán mà không cần nhập tay từng dòng.

##  Tính năng chính

-  **Tải ảnh hóa đơn** trực tiếp trên biểu mẫu chi phí
-  **OCR cục bộ** bằng Tesseract (hỗ trợ tiếng Việt + tiếng Anh)
-  **Trích xuất cấu trúc** bằng LLM: nhà cung cấp, ngày, số tiền, thuế, danh mục
-  **Xác thực số học**: kiểm tra `tạm tính + thuế = tổng cộng` trước khi điền
-  **Trạng thái rõ ràng**: Chưa xử lý / Đang xử lý / Đã đọc / Cần xem lại / Lỗi
-  **Ưu tiên cục bộ**: mặc định không gửi ảnh ra ngoài máy

##  Yêu cầu hệ thống

- Odoo 20 Community (đã cài theo hướng dẫn bên dưới)
- Python 3.12
- Tesseract OCR với gói ngôn ngữ tiếng Việt
- (Tùy chọn) Ollama hoặc API LLM để trích xuất cấu trúc

---

##  Bắt đầu trên Ubuntu WSL 2

Trên Windows, cài Ubuntu của Canonical từ Microsoft Store. Kiểm tra bằng
`wsl -l -v` trong PowerShell. Dòng Ubuntu cần hiển thị `VERSION 2`.

Trong cửa sổ Ubuntu, cài Git nếu máy chưa có:

```bash
sudo apt update
sudo apt install -y git