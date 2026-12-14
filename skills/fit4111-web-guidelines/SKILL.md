---
name: fit4111-web-guidelines
description: Quy chuẩn thiết kế giao diện responsive (Desktop/Mobile), trải nghiệm đối chiếu hóa đơn song song, khả năng truy cập bàn phím, hiển thị lỗi trực quan và xuất báo cáo CSV chuẩn UTF-8 BOM (FIT4111 — Đề tài 03).
---

# Quy Chuẩn Giao Diện Web & Xuất Báo Cáo (`app-php/templates/`, `app-php/public/`)

Tài liệu này quy định tiêu chuẩn HTML5, CSS3, JavaScript và định dạng tệp xuất CSV cho ứng dụng **Sổ chi tiêu đọc hóa đơn từ ảnh**, đảm bảo thao tác thuận tiện trên cả máy tính lẫn điện thoại.

---

## 1. Bố cục Responsive đa thiết bị (Desktop & Mobile)

Màn hình đối chiếu hóa đơn (`receipt-review.php`) và danh sách sổ chi tiêu (`expense-list.php`) bắt buộc thích ứng linh hoạt theo kích thước màn hình:

* **Trên màn hình máy tính (`min-width: 768px`):**
  * Sử dụng CSS Grid hoặc Flexbox chia **2 cột song song**:
    * **Cột trái:** Hiển thị ảnh hóa đơn đã tải lên (có khung cuộn hoặc phóng to nhẹ để đọc rõ từng dòng chữ nhỏ).
    * **Cột phải:** Hiển thị biểu mẫu 3 trường bắt buộc (`Cửa hàng`, `Ngày mua`, `Tổng tiền`), ô chọn `Nhóm chi`, `Ghi chú` và nút **Xác nhận lưu**.
* **Trên màn hình điện thoại (`max-width: 767px`):**
  * Tự động chuyển sang bố cục **1 cột xếp dọc** (ảnh hóa đơn nằm trên, biểu mẫu đối chiếu nằm ngay bên dưới).
  * Không được xuất hiện thanh cuộn ngang (`overflow-x: hidden`); các nút bấm có chiều cao tối thiểu `44px` để dễ chạm trên màn hình cảm ứng.
  * Bảng danh sách chi tiêu trên điện thoại vẫn hiển thị đầy đủ thông tin cốt lõi (tên cửa hàng, ngày, nhóm chi, số tiền và nút sửa/xóa).

---

## 2. Khả năng truy cập (Accessibility) & Thao tác bàn phím

1. **Nhãn biểu mẫu rõ ràng:**
   * 100% ô nhập liệu (`<input>`, `<select>`) phải có thẻ `<label for="...">` gắn đúng `id` tương ứng; không chỉ dùng `placeholder` thay cho nhãn.
2. **Điều hướng bằng bàn phím:**
   * Người dùng có thể di chuyển tuần tự qua các ô nhập và nút bấm bằng phím `Tab` / `Shift + Tab` với viền focus (`:focus-visible`) rõ ràng, và gửi biểu mẫu bằng phím `Enter`.
3. **Thuộc tính kiểm tra hỗ trợ phía trình duyệt:**
   * Sử dụng đúng loại thẻ nhập liệu (`type="date"` cho ngày mua, `type="number"` với `min="1"` cho tổng tiền) kết hợp kiểm tra lại ở phía máy chủ PHP.

---

## 3. Quản lý trạng thái giao diện & Hiển thị lỗi trực quan

Giao diện phải phản hồi rõ ràng bằng tiếng Việt có dấu ở mọi trạng thái hoạt động:

* **Trạng thái đang xử lý OCR:** Hiển thị thông báo bằng chữ (ví dụ: *"Đang nhận dạng thông tin hóa đơn, vui lòng chờ..."*) và vô hiệu hóa tạm thời nút gửi để tránh bấm nhiều lần.
* **Trạng thái chưa có dữ liệu (Empty State):** Khi tháng lọc hoặc nhóm chi chưa có giao dịch nào, hiển thị thông báo hướng dẫn (ví dụ: *"Chưa có khoản chi nào trong tháng này. Hãy tải ảnh hóa đơn hoặc thêm khoản chi thủ công."*) thay vì để bảng trắng trống trơn.
* **Trạng thái lỗi OCR / Lỗi nhập liệu:**
  * Nếu trường nào bị thiếu hoặc sai định dạng (từ Python trả về hoặc do người dùng sửa sai), tô viền đỏ ô đó và hiển thị **thông báo lỗi ngay bên dưới/bên cạnh ô cần sửa**.
  * **Bắt buộc giữ lại** ảnh hóa đơn và toàn bộ giá trị hợp lệ ở các ô còn lại để người dùng không phải nhập lại từ đầu.
* **Trạng thái dịch vụ Python ngắt kết nối / Timeout:**
  * Giữ nguyên ảnh đã tải lên bên cột trái, hiển thị khung cảnh báo trạng thái kèm 2 nút hành động rõ ràng: **Thử lại OCR** và **Nhập tay thủ công**.

---

## 4. Quy chuẩn tổng hợp số liệu & Xuất tệp CSV dùng lại

1. **Tương tác xem chi tiết theo nhóm:**
   * Tại khu vực tổng hợp chi tiêu theo nhóm (ví dụ: *Ăn uống*, *Đi lại*, *Học tập*), cho phép người dùng bấm trực tiếp vào số tổng của từng nhóm để lọc và xem các giao dịch cấu thành nên con số đó.
2. **Định dạng xuất tệp CSV (`CsvExporter.php`):**
   * Xuất dữ liệu theo đúng kỳ lọc đang xem trên màn hình (ví dụ: `so-chi-tieu-2026-11.csv`).
   * **Mã hóa UTF-8 có BOM:** Ghi chuỗi byte `\xEF\xBB\xBF` ở đầu tệp để khi mở bằng Microsoft Excel hoặc LibreOffice Calc không bị lỗi font tiếng Việt.
   * **Cấu trúc cột chuẩn:** `STT,Ngay_mua,Cua_hang,Nhom_chi,So_tien_VND,Ghi_chu`.
   * **Toàn vẹn số liệu:** Cột `So_tien_VND` xuất dạng số nguyên thuần túy (`58000`, `200000`) để phần mềm bảng tính tự động tính hàm `SUM()` khớp tuyệt đối với tổng chi tiêu hiển thị trên trang web.
