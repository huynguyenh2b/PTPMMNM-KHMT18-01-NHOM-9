# Phân Công & Minh Chứng Đóng Góp — Thành Viên 3 (Anh Tú)

* **Vai trò:** Giao diện Responsive & Biểu đồ, Bộ dữ liệu mẫu CORD, Đánh giá mô hình & Tài liệu bản quyền
* **Tiền tố nhánh Git:** `feat/ui-...`, `feat/data-...`, `docs/...`
* **Người review chéo PR:** Hoàng Diễm (TV2)

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **TV3-01** | Giao diện quét ảnh, đối chiếu song song & bảng tách món Responsive | `app-php/templates/upload.php`, `public/css/style.css`, `public/js/app.js` | PC xếp 2 cột song song, mobile xếp gọn 2 hàng; hiển thị nhãn `⚡ Gemini Vision` / `🖥️ Tesseract Offline` và khóa nút khi đang quét | `#20` | `#...` | Hoàn thành |
| **TV3-02** | Giao diện Dashboard biểu đồ Chart.js, Lịch chi tiêu & Click-through | `app-php/templates/dashboard.php`, `calendar.php`, `layout.php` | Biểu đồ tròn tỷ trọng nhóm + biểu đồ cột 6 tháng; bấm vào nhóm mở thẳng trang Giao dịch đã lọc sẵn | `#21` | `#...` | Hoàn thành |
| **TV3-03** | Giao diện Giao dịch, Nhập tay, Danh mục & Popup Modal xem ảnh | `app-php/templates/expenses.php`, `manual_expense.php`, `categories.php` | Xem ảnh hóa đơn dạng Popup Modal (đóng bằng `ESC`), báo lỗi trực quan, thao tác sửa/xóa thuận tiện | `#22` | `#...` | Đang hoàn thiện |
| **TV3-04** | Xây dựng bộ ảnh hóa đơn mẫu (CORD) & che mờ PII | `data/sample/` | Che mờ 100% SĐT, tên khách, mã QR/thẻ cá nhân; tách riêng mẫu cửa hàng mới vào tập `held-out` | `#23` | `#...` | Hoàn thành |
| **TV3-05** | Chạy đánh giá so sánh Tesseract vs Gemini Vision & phân tích ca lỗi | `service-python/tests/evaluate_compare.py`, `docs/evaluation-report.md` | Báo cáo exact-match accuracy riêng từng trường (`store_name`, `purchase_date`, `total_amount`) kèm phân tích ca lỗi điển hình | `#24` | `#...` | Hoàn thành |
| **TV3-06** | Lập danh mục giấy phép thư viện, mô hình & nguồn dữ liệu | `docs/licenses-and-sources.md` | Ghi rõ tên, phiên bản và giấy phép (Apache 2.0, MIT...) của Tesseract, Gemini API, Chart.js, PHP/Python packages | `#25` | `#...` | Đang hoàn thiện |

---

## 2. Trách nhiệm phối hợp & Chuẩn bị bảo vệ

* **Kiểm thử chéo nội bộ:** Clone kho mã về máy Linux/WSL2 mới và chạy thử toàn bộ hệ thống chỉ dựa vào `README.md` để xác nhận tài liệu cài đặt không thiếu bước.
* **Kỹ năng vấn đáp & sửa nóng:** Nắm chắc CSS Grid/Flexbox responsive, cấu hình Chart.js, cách che mờ PII và số liệu so sánh độ chính xác giữa Tesseract Offline và Gemini Vision.
