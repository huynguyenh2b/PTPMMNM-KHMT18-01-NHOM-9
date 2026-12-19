# FIT4111 Chủ đề 03: Sổ Chi Tiêu Đọc Hóa Đơn Từ Ảnh (Receipt OCR Expense Tracker)

## 1. Tổng quan & Môi trường kiểm thử
Ứng dụng web quản lý chi tiêu cá nhân kết hợp **OCR + AI Vision** theo quy trình **Human-in-the-loop** (người dùng đối chiếu song song ảnh hóa đơn và sửa lỗi nhận dạng trước khi xác nhận lưu vào sổ).

**5 nhóm chức năng chính:**
1. Quản lý sổ chi tiêu, nhóm chi và nhập giao dịch thủ công.
2. Tải ảnh hóa đơn, tự động nhận dạng OCR (ưu tiên **Gemini Vision**, dự phòng **Tesseract Offline**) kèm tách món & phân loại theo nhóm.
3. Đối chiếu song song, kiểm tra khớp tổng tiền và chỉ cộng vào sổ chi tiêu **sau khi người dùng xác nhận lưu**.
4. Tra cứu nâng cao (theo từ khóa, nhóm, ngày, tháng, năm), xem ảnh hóa đơn dạng Popup Modal, sửa/xóa giao dịch.
5. Báo cáo Dashboard trực quan (biểu đồ Chart.js, click-through vào từng nhóm) và xuất tệp CSV (UTF-8 BOM, chống CSV Injection).

**Môi trường đã kiểm thử:**
- Hệ điều hành: Ubuntu (WSL2 / Linux)
- PHP: `8.5.4` (PDO MySQL, cURL)
- Python: `3.14.4` (FastAPI, Uvicorn, Pillow, PyTesseract)
- CSDL: MySQL 8.x

---

## 2. Cài đặt & Thiết lập từ thư mục rỗng
```bash
git clone <URL_REPO_CUA_NHOM>
cd PTPMMNM-KHMT18-01-NHOM-9
git checkout v1.0.0

cp .env.example .env
# Điền thông tin MySQL và (tùy chọn) GEMINI_API_KEY vào file .env

./scripts/setup.sh
./scripts/seed.sh
```

---

## 3. Khởi động & Kiểm chứng (Demo bảo vệ `258.000 VNĐ`)
**Thứ tự khởi động:** MySQL → Dịch vụ Python OCR (`127.0.0.1:8000`) → Web PHP (`127.0.0.1:8080`).

```bash
./scripts/run.sh
```
- Kiểm tra trạng thái Python OCR: `http://127.0.0.1:8000/health` → `{"status":"ok",...}`
- Truy cập giao diện Web: `http://127.0.0.1:8080`

**Chạy bộ kiểm thử tự động (API Python + Đánh giá `held-out` + Luồng tích hợp `200k + (88k -> 58k) = 258k`):**
```bash
./scripts/test.sh
```

---

## 4. Dữ liệu, Mô hình & Đánh giá (Chuẩn CORD)
- **Thư viện & Mô hình:**
  - `Tesseract OCR (vie+eng)` — Apache License 2.0 (dự phòng 100% offline).
  - `Gemini 3.5 Flash Lite Vision API` — Google AI (tùy chọn khi cấu hình `GEMINI_API_KEY` trong `.env`).
  - `Chart.js 4.4.7` — MIT License.
- **Tổ chức dữ liệu:** Theo chuẩn trường của bộ dữ liệu **CORD** (`store_name`, `purchase_date`, `total_amount`). Ảnh mẫu đã ẩn thông tin cá nhân (PII) và tách riêng mẫu cửa hàng chưa gặp (`held-out`) để đánh giá.
- **Chạy đánh giá so sánh:**
  ```bash
  service-python/.venv/bin/python3 service-python/tests/evaluate_compare.py
  ```
- **Phân tích ca nhận dạng lỗi điển hình:**
  - Trên ảnh chụp tay bị nghiêng hoặc in mờ (ví dụ hóa đơn nhà hàng nhiều cột), `Tesseract Offline` dễ đọc nhầm chữ số `0` thành chữ `O` hoặc nhận nhầm số điện thoại/địa chỉ ở đầu hóa đơn thành giá món, dẫn đến tổng các món lệch với tổng hóa đơn.
  - **Cách khắc phục:** Kết hợp tiền xử lý ảnh + Gemini Vision đọc trực tiếp bố cục bảng, đồng thời bắt buộc đối chiếu `Tổng các món == Tổng hóa đơn` ở cả trình duyệt lẫn server PHP (bọc MySQL Transaction) trước khi ghi sổ.

---

## 5. Ví dụ đầu ra tái sử dụng (CSV)
- Tại trang **Báo cáo** hoặc **Giao dịch**, nhấn **Xuất CSV** để tải tệp `so_chi_tieu_YYYY-MM.csv` (mã hóa UTF-8 BOM).
- Mở bằng **Excel** hoặc **LibreOffice Calc**: kiểm tra hiển thị tiếng Việt có dấu chuẩn và tính `SUM()` cột `total_amount` khớp hoàn toàn với tổng chi hiển thị trên giao diện web.
