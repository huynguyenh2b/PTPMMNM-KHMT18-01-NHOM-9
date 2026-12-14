# Kịch Bản Kiểm Thử Bảo Vệ & Xử Lý Lỗi Mạng (FIT4111 — Đề tài 03)

Tài liệu này mô tả các ca kiểm thử bắt buộc dùng cho kiểm thử tích hợp tự động (`app-php/tests/`, `scripts/test.sh`) và trình diễn trực tiếp trong buổi bảo vệ đồ án.

---

## Ca 1: Kịch bản chuẩn — Sửa kết quả OCR nhận dạng nhầm (Ca bảo vệ chính)

### 1. Mục tiêu
Chứng minh hệ thống tuân thủ nguyên tắc **chỉ cộng vào tổng chi tiêu tháng sau khi người dùng xác nhận lưu**, cho phép đối chiếu ảnh và sửa lỗi nhận dạng của mô hình AI.

### 2. Dữ liệu đầu vào (Pre-conditions)
* Cơ sở dữ liệu đã chạy migration và seed mẫu (`database/seed/001_seed.sql`).
* Trong tháng 11, sổ chi tiêu đã có sẵn các khoản chi đã xác nhận với tổng cộng là **`200.000 đ`**.
* Ảnh hóa đơn đầu vào (`data/sample/receipts/receipt_58k.jpg`) có giá trị thực tế trên ảnh là **`58.000 đ`**, nhưng dịch vụ Python OCR trả về kết quả nhận dạng nhầm là **`88.000 đ`**.

### 3. Các bước thực hiện
1. Người dùng chọn ảnh `receipt_58k.jpg` và bấm tải lên.
2. Ứng dụng PHP gửi ảnh sang dịch vụ Python (`POST /v1/ocr/receipt`) kèm `request_id` duy nhất.
3. Dịch vụ Python trả về JSON:
   * `store_name`: `"Cửa hàng Tiện lợi Minh Anh"` (`valid: true`)
   * `purchase_date`: `"2026-11-18"` (`valid: true`)
   * `total_amount`: `88000` (`valid: true`)
4. **Kiểm tra trạng thái trung gian:** Tại thời điểm này (chưa bấm Xác nhận lưu), tổng chi tiêu tháng 11 trên sổ vẫn phải giữ nguyên **`200.000 đ`**.
5. Trên màn hình đối chiếu song song, người dùng nhìn ảnh bên trái (`58.000 đ`), sửa ô **Tổng tiền** bên phải từ `88000` thành `58000`, chọn nhóm chi (ví dụ: *Ăn uống*) và bấm **Xác nhận lưu**.

### 4. Kết quả kỳ vọng (Expected Result)
* Bản ghi khoản chi mới được lưu vào bảng `expenses` với số tiền chính xác là **`58.000 đ`**.
* Tổng chi tiêu tháng 11 trên giao diện web cập nhật ngay lập tức thành **`258.000 đ`** (`200.000 đ + 58.000 đ`).
* Tổng của nhóm chi *Ăn uống* tăng thêm đúng `58.000 đ`.
* Khi xuất báo cáo CSV tháng 11, tổng cột số tiền bằng đúng **`258.000 đ`**.

---

## Ca 2: Xử lý lỗi khi dịch vụ Python OCR tắt hoặc quá thời gian chờ (Timeout)

### 1. Mục tiêu
Chứng minh ứng dụng web PHP hoạt động bền bỉ, không sập trang (HTTP 500), không làm mất ảnh đã tải lên và không tạo bản ghi trùng lặp khi dịch vụ AI gặp sự cố.

### 2. Kịch bản 2A — Dịch vụ Python bị ngắt kết nối hoặc Timeout
1. Tắt tiến trình dịch vụ Python (`service-python`) hoặc cấu hình `PYTHON_TIMEOUT=1` để giả lập quá thời gian chờ.
2. Người dùng tải lên một ảnh hóa đơn hợp lệ (`receipt_test_timeout.jpg`).
3. **Kết quả kỳ vọng:**
   * PHP giữ lại tệp ảnh đã lưu trong thư mục `uploads/` và hiển thị ảnh bình thường trên màn hình đối chiếu.
   * Hiển thị thông báo trạng thái rõ ràng bằng chữ: *"Không thể kết nối dịch vụ nhận dạng tự động. Bạn có thể bấm Thử lại hoặc nhập thông tin thủ công."*
   * Cung cấp 2 nút hành động: **Thử lại OCR** và **Nhập tay thủ công**.
4. Bật lại dịch vụ Python và bấm nút **Thử lại OCR**:
   * PHP gửi lại đúng `request_id` của lần tải lên đó.
   * Hệ thống điền dữ liệu vào 3 ô nhập liệu và **không tạo thêm bản ghi nháp trùng lặp** trong bảng `receipt_uploads`.

### 3. Kịch bản 2B — Chuyển sang nhập tay hoàn toàn khi AI không khả dụng
1. Khi dịch vụ Python đang tắt, người dùng chọn **Nhập tay thủ công**.
2. Người dùng tự điền `Cửa hàng`, `Ngày mua`, `Tổng tiền` dựa trên ảnh hiển thị bên cạnh và bấm **Xác nhận lưu**.
3. **Kết quả kỳ vọng:** Khoản chi được lưu thành công và cộng vào tổng tháng chính xác như luồng bình thường.

---

## Ca 3: Ảnh mờ thiếu trường dữ liệu & Kiểm tra nhập liệu sai định dạng

### 1. Mục tiêu
Đảm bảo giao diện báo lỗi trực quan ngay cạnh từng trường dữ liệu và giữ lại các giá trị hợp lệ người dùng đã nhập.

### 2. Các bước thực hiện
1. Tải lên ảnh hóa đơn bị mờ phần ngày mua (`receipt_blur_date.jpg`).
2. Dịch vụ Python trả về `purchase_date` có trạng thái `missing` hoặc `invalid_format`.
3. **Kết quả kỳ vọng trên giao diện:**
   * Ô **Cửa hàng** và **Tổng tiền** vẫn điền sẵn giá trị đọc được.
   * Ô **Ngày mua** được đánh dấu viền đỏ kèm thông báo lỗi ngay bên cạnh (*"Không đọc được ngày mua, vui lòng kiểm tra lại"*).
4. Người dùng cố tình nhập số tiền âm (`-50000`) hoặc chữ (`abc`) vào ô **Tổng tiền** rồi bấm lưu:
   * **Kết quả kỳ vọng:** Server-side validation chặn lưu, báo lỗi ngay tại ô **Tổng tiền**, đồng thời **giữ nguyên** tên cửa hàng, ngày mua và nhóm chi người dùng đã chọn trước đó.

---

## Ca 4: Sửa và Xóa giao dịch đã lưu

### 1. Các bước thực hiện
1. Từ danh sách giao dịch tháng 11 (đang có tổng `258.000 đ`), mở khoản chi `58.000 đ` vừa tạo và sửa thành `68.000 đ`.
   * **Kết quả kỳ vọng:** Tổng tháng 11 cập nhật ngay thành `268.000 đ`.
2. Xóa khoản chi `68.000 đ` vừa sửa.
   * **Kết quả kỳ vọng:** Tổng tháng 11 quay về đúng `200.000 đ`, tổng nhóm chi tương ứng giảm đi `68.000 đ`.
