---
name: fit4111-ocr-pipeline
description: Quy chuẩn xây dựng dịch vụ Python OCR (FastAPI), tiền xử lý ảnh hóa đơn tiếng Việt, bóc tách 3 trường dữ liệu (store_name, purchase_date, total_amount) và đánh giá mô hình theo chuẩn CORD.
---

# Quy Chuẩn Dịch Vụ OCR & Trích Xuất Thông Tin (`service-python/`)

Tài liệu này quy định quy trình xử lý ảnh, nhận dạng ký tự quang học (OCR), bóc tách trường dữ liệu và giao thức phản hồi JSON của dịch vụ AI Python trong hệ thống **Sổ chi tiêu đọc hóa đơn từ ảnh**.

---

## 1. Kiến trúc nội bộ dịch vụ Python (`service-python/app/`)

Dịch vụ chạy độc lập qua FastAPI và không kết nối trực tiếp tới CSDL chính. Mã nguồn được tách thành 4 thành phần rõ ràng:

* `main.py`: Khai báo ứng dụng FastAPI, endpoint `GET /health` và `POST /v1/ocr/receipt`, xử lý ngoại lệ toàn cục để luôn trả JSON hợp lệ.
* `preprocessor.py`: Tiền xử lý ảnh hóa đơn bằng OpenCV/Pillow (chuyển thang xám, khử nhiễu, cân bằng độ tương phản, xoay thẳng góc nghiêng nhẹ).
* `ocr_engine.py`: Tích hợp mô hình OCR tiếng Việt (PaddleOCR / VietOCR / EasyOCR), đọc toàn bộ dòng văn bản kèm tọa độ hộp bao (bounding box) và độ tin cậy.
* `extractor.py`: Bóc tách và chuẩn hóa 3 trường dữ liệu bắt buộc từ văn bản thô.

---

## 2. Quy tắc bóc tách & chuẩn hóa 3 trường bắt buộc

1. **`store_name` (Tên cửa hàng):**
   * Ưu tiên các dòng văn bản nằm ở vùng trên cùng (top 25% chiều cao ảnh), loại bỏ các từ tiêu đề chung như `"HÓA ĐƠN BÁN LẺ"`, `"PHIẾU THANH TOÁN"`, `"BIÊN LAI"`.
   * Nếu không tìm thấy chuỗi hợp lệ, trả về giá trị rỗng `""` và đánh dấu trạng thái `missing`.
2. **`purchase_date` (Ngày mua):**
   * Nhận diện các định dạng phổ biến trên hóa đơn Việt Nam (`DD/MM/YYYY`, `DD-MM-YYYY`, `YYYY-MM-DD`, `DD/MM/YY`) và quy đổi về chuẩn duy nhất **`YYYY-MM-DD`**.
   * Kiểm tra tính hợp lệ lịch (ví dụ loại bỏ ngày `32/13/2026`); nếu sai định dạng hoặc không đọc được, đánh dấu `invalid_format` hoặc `missing`.
3. **`total_amount` (Tổng tiền):**
   * Tìm dòng gắn với từ khóa tổng kết (`"TỔNG CỘNG"`, `"TỔNG TIỀN"`, `"THÀNH TIỀN"`, `"TỔNG THANH TOÁN"`, `"TOTAL"`).
   * **Loại trừ nhầm lẫn:** Bỏ qua các dòng `"TIỀN KHÁCH ĐƯA"`, `"TIỀN MẶT"`, `"TIỀN THỪA"`, `"TRẢ LẠI"`.
   * Chuyển đổi chuỗi tiền Việt (`58.000đ`, `58,000 VND`) thành số nguyên dương (`58000`). Nếu không trích xuất được số nguyên $> 0$, đánh dấu `missing` hoặc `invalid_format`.

---

## 3. Chuẩn phản hồi JSON & Quản lý phiên bản mô hình

Mọi phản hồi từ `POST /v1/ocr/receipt` phải tuân thủ cấu trúc sau:

```json
{
  "request_id": "req-20261118-001",
  "status": "ok",
  "fields": {
    "store_name": { "value": "Nhà thuốc Long Châu", "status": "valid" },
    "purchase_date": { "value": "2026-11-18", "status": "valid" },
    "total_amount": { "value": 58000, "status": "valid" }
  },
  "missing_or_invalid": [],
  "model_version": "paddleocr-vi-v1.0"
}
