# Danh Mục Giấy Phép, Mô Hình & Nguồn Dữ Liệu

- **Mã đầu việc:** TV3-06 (`#25`)
- **Người thực hiện:** Phạm Anh Tú (TV3)
- **Người review chéo:** Hoàng Diễm (TV2)
- **Phạm vi:** Thư viện PHP/Python, giao diện biểu đồ, công cụ OCR/Vision, mô hình/API và bộ dữ liệu mẫu.

> **Nguyên tắc nghiệm thu:** Mọi số phiên bản (`version`) trong tài liệu này phải được đối chiếu trực tiếp từ `composer.lock`, `requirements.txt` / `pyproject.toml`, `package-lock.json` (nếu có) và output `--version` trên môi trường chạy thực tế; không tự suy đoán phiên bản.

---

## 1. Công cụ OCR, Vision & API mô hình

| Thành phần | Vai trò trong hệ thống | Phiên bản | Giấy phép / Điều khoản | Ghi chú tuân thủ |
| :--- | :--- | :---: | :--- | :--- |
| **Tesseract OCR** | Trích xuất OCR offline | `TBD` *(chạy `tesseract --version`)* | Apache License 2.0 | Cần kiểm tra thêm giấy phép gói ngôn ngữ (`tessdata`) nếu đóng gói kèm |
| **Google Gemini API (Vision)** | Trích xuất hóa đơn bằng mô hình thị giác | `TBD` *(model ID trong `.env`/service)* | Điều khoản dịch vụ API thương mại / Google APIs Terms | Không commit API key; tuân thủ giới hạn dữ liệu & lưu vết theo cấu hình dự án |

---

## 2. Thư viện giao diện & biểu đồ

| Thành phần | Vai trò trong hệ thống | Phiên bản | Giấy phép | Ghi chú tuân thủ |
| :--- | :--- | :---: | :--- | :--- |
| **Chart.js** | Biểu đồ tỷ trọng nhóm & cột 6 tháng trên Dashboard | `TBD` *(xem CDN/bundle trong `layout.php`)* | MIT License | Giữ thông báo bản quyền nếu vendoring file vào `public/` |

---

## 3. Phụ thuộc backend & service (PHP / Python)

### 3.1. PHP (`app-php/`)
| Gói / Thành phần | Phiên bản | Giấy phép | Nguồn đối chiếu |
| :--- | :---: | :--- | :--- |
| `TBD` *(liệt kê từ `composer.lock` hoặc `vendor/`)* | `TBD` | `TBD` | `app-php/composer.json`, `composer.lock` |

### 3.2. Python (`service-python/`)
| Gói / Thành phần | Phiên bản | Giấy phép | Nguồn đối chiếu |
| :--- | :---: | :--- | :--- |
| `TBD` *(liệt kê từ `requirements.txt` / `pyproject.toml`)* | `TBD` | `TBD` | `pip list` / lockfile môi trường ảo |

---

## 4. Nguồn dữ liệu & xử lý PII

| Tập dữ liệu | Mục đích | Nguồn gốc | Giấy phép / Điều kiện | Xử lý quyền riêng tư |
| :--- | :--- | :--- | :--- | :--- |
| **CORD** (mẫu hóa đơn) | Bộ ảnh mẫu trong `data/sample/` | Dataset CORD (đối chiếu link/card gốc của nhóm) | `TBD` *(kiểm tra dataset card gốc)* | Che mờ 100% SĐT, tên khách, mã QR/thẻ cá nhân trước khi lưu |
| **Tập `held-out`** | Đánh giá cửa hàng/layout mới | Nội bộ / chọn lọc riêng cho kiểm thử | `TBD` | Tách riêng khỏi `data/sample/`, loại bỏ PII trước khi đưa vào repo |

---

## 5. Giấy phép của chính repository

- Tham chiếu tệp **`LICENSE`** tại thư mục gốc của kho mã.
- Khi phân phối lại hoặc nộp báo cáo/minh chứng, đảm bảo kèm đầy đủ văn bản giấy phép của các thành phần **MIT** / **Apache 2.0** theo yêu cầu của từng gói.

---

## 6. Lệnh kiểm tra nhanh trước khi chốt PR

```bash
# 1. Phiên bản Tesseract & ngôn ngữ
tesseract --version

# 2. Gói Python (chạy trong venv của service-python)
python -m pip list --format=json

# 3. Gói PHP (nếu có Composer)
composer show --format=json --working-dir=app-php
