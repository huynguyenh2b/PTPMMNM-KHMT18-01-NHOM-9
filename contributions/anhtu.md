# Phân Công & Minh Chứng Đóng Góp — Thành Viên 3

* **Vai trò:** Giao diện Responsive, Bộ dữ liệu mẫu tiếng Việt (CORD), Đánh giá mô hình & Tài liệu bản quyền
* **Tiền tố nhánh Git:** `feat/ui-...`, `feat/data-...`, `docs/...`
* **Người review chéo PR:** Thành viên 2

---

## 1. Danh mục đầu việc & Tiêu chí hoàn thành

| Mã việc | Tên đầu việc (GitHub Issue) | Tệp / Thư mục thực hiện | Tiêu chí nghiệm thu (Acceptance Criteria) | Issue | PR | Trạng thái |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| **TV3-01** | Thiết kế giao diện đối chiếu hóa đơn song song (Responsive) | `app-php/templates/receipt-review.php`, `app-php/public/assets/style.css` | Máy tính xếp ngang 2 cột (ảnh cạnh 3 ô), điện thoại xếp dọc 1 cột không tràn khung | `#20` | `#...` | Chưa làm |
| **TV3-02** | Thiết kế giao diện sổ chi tiêu, lọc kỳ & chi tiết nhóm chi | `app-php/templates/expense-list.php`, `layout.php` | Bấm vào tổng từng nhóm xem được giao dịch cấu thành; thao tác sửa/xóa trực quan | `#21` | `#...` | Chưa làm |
| **TV3-03** | Chuẩn hóa truy cập bàn phím & hiển thị lỗi trực quan | `app-php/templates/*.php`, `app-php/public/assets/app.js` | Đủ `<label for>`, điều hướng `Tab`/`Enter`, báo lỗi ngay cạnh ô sai và giữ nguyên giá trị hợp lệ | `#22` | `#...` | Chưa làm |
| **TV3-04** | Xây dựng bộ ảnh hóa đơn mẫu (CORD) & che mờ PII | `data/sample/receipts/`, `data/sample/ground_truth.csv`, `sample_export.csv` | Che mờ 100% SĐT, tên khách, số thẻ/QR cá nhân; tách riêng ảnh cửa hàng mới vào tập `test` | `#23` | `#...` | Chưa làm |
| **TV3-05** | Đo độ chính xác từng trường & phân tích ca nhận dạng sai | `README.md` (mục Đánh giá mô hình) | Báo cáo tỷ lệ đúng riêng cho `store_name`, `purchase_date`, `total_amount` kèm phân tích ít nhất 1 ca lỗi | `#24` | `#...` | Chưa làm |
| **TV3-06** | Lập danh mục giấy phép thư viện, mô hình & dữ liệu | `docs/licenses-and-data.md` | Ghi rõ nguồn, phiên bản và giấy phép của toàn bộ thư viện PHP, Python, mô hình OCR và dữ liệu | `#25` | `#...` | Chưa làm |

---

## 2. Trách nhiệm phối hợp & Chuẩn bị bảo vệ

* **Kiểm thử chéo nội bộ:** Đóng vai người dùng/nhóm khác, clone kho mã về máy Linux trống và chạy thử toàn bộ hệ thống chỉ dựa vào `README.md` trước khi Nhóm trưởng tạo Release `v1.0.0`.
* **Kỹ năng sửa nóng khi bảo vệ:** Nắm chắc CSS Grid/Flexbox responsive, cách hiển thị cảnh báo lỗi trên biểu mẫu và giải thích rõ quy trình ẩn danh dữ liệu cá nhân (PII) cùng số liệu đánh giá mô hình.
