# Sổ chi tiêu đọc hóa đơn từ ảnh

Ứng dụng web giúp một người dùng ghi sổ chi tiêu cá nhân: chụp hoặc tải ảnh hóa đơn, hệ thống tự đọc
**cửa hàng, ngày mua, tổng tiền**, người dùng **kiểm tra và sửa**, sau đó mới ghi vào sổ.
Kết quả OCR chỉ là bản nháp, nên đọc sai (ví dụ 58.000 thành 88.000) không làm lệch tổng tháng.

## Người dùng và chức năng

Người dùng: một người tự quản lý chi tiêu cá nhân (không cần đăng nhập).

| # | Chức năng | Trang |
|---|-----------|-------|
| 1 | Quản lý sổ: nhóm chi, thêm khoản chi bằng tay | `categories.php`, `expense_form.php` |
| 2 | Nhận dạng hóa đơn: ảnh cạnh 3 trường, trường thiếu được tô vàng, đọc lại từng ảnh | `upload.php`, `review.php` |
| 3 | Xác nhận và lưu: chỉ khi bấm "Ghi chi tiêu" mới cộng vào sổ, gắn với ảnh | `review.php` |
| 4 | Tra cứu, sửa, xóa giao dịch theo tháng và nhóm | `expenses.php`, `expense_form.php` |
| 5 | Tổng hợp tháng và theo nhóm, xuất CSV | `index.php`, `export.php` |

## Kiến trúc

```
Trình duyệt <-- HTML --> PHP (web/) <-- JSON/HTTP --> Python (ocr-service/): Tesseract + tách trường
                           |
                       PostgreSQL (ảnh, kết quả OCR nháp, khoản chi) + storage/uploads (tệp ảnh)
```

- `web/`: giao diện, kiểm tra dữ liệu, nghiệp vụ, ghi CSDL (PHP 8.1 trở lên).
- `ocr-service/`: dịch vụ OCR (FastAPI). `extractor.py` chứa quy tắc tách trường, không phụ thuộc thư viện ngoài.
- `db/schema.sql`: lược đồ. `data/`: ảnh mẫu và file đáp án. `tests/`, `scripts/`: kiểm thử và script.

## Cài đặt và chạy

Môi trường đã thử: *(nhóm điền: hệ điều hành, phiên bản PHP, Python, PostgreSQL, Tesseract)*.
Yêu cầu: Ubuntu 22.04 hoặc WSL2 trên Windows, quyền `sudo`.

```bash
git clone <địa-chỉ-repo> so-chi-tieu && cd so-chi-tieu
bash scripts/setup.sh        # cài gói, tạo .env từ .env.example, tạo CSDL từ rỗng, cài thư viện Python
bash scripts/run.sh          # chạy OCR (cổng 8001) và web (cổng 8000)
# mở http://localhost:8000
bash scripts/run_tests.sh    # chạy toàn bộ kiểm thử
```

Cấu hình nằm trong `.env` (mẫu: `.env.example`). Hãy đổi `DB_PASS` trước khi dùng thật.

## Dữ liệu mẫu và mô hình

- **Mô hình:** Tesseract OCR (Apache-2.0) với dữ liệu ngôn ngữ `vie` và `eng`; tách trường bằng quy tắc
  trong `ocr-service/extractor.py`. Không huấn luyện mô hình riêng.
- **Tham khảo cách đặt tên trường:** bộ dữ liệu CORD (3 trường: cửa hàng, ngày, tổng tiền tương ứng
  `store`, `date`, `total`). Dữ liệu CORD không được sao chép vào repo.
- **Ảnh mẫu:** `scripts/make_sample_receipts.py` tạo hóa đơn tiếng Việt giả, không có thông tin cá nhân.
  Cửa hàng chia hai nhóm: `dev` (chỉnh quy tắc) và `test` (cửa hàng khác, chỉ để đo).
  Đáp án nằm ở `data/ground_truth.csv` (`image,split,store,date,total`).
- **Đo kết quả:** `cd ocr-service && .venv/bin/python evaluate.py --split test`.
  *(Nhóm điền kết quả đo được và một trường hợp đọc sai kèm nguyên nhân, ví dụ:
  "test_2_05.png đọc sai tổng vì ảnh bị nhòe làm 8 thành 3".)*

## Giao tiếp PHP và Python

`POST {OCR_URL}/extract`, tệp ảnh gửi ở trường form `file`. Phản hồi:

```json
{"store": "SIÊU THỊ MINH ANH", "date": "2026-11-20", "total": 58000, "missing": [], "status": "ok"}
```

Trường không đọc được trả `null` và được liệt kê trong `missing`; `status` là `ok`, `partial` hoặc `failed`:

```json
{"store": "Quán Cơm Bà Sáu", "date": null, "total": null, "missing": ["date", "total"], "status": "partial"}
```

Nếu dịch vụ OCR lỗi hoặc quá hạn, PHP báo trên màn hình và cho thử lại hoặc nhập tay.
Bấm xác nhận nhiều lần không tạo bản ghi trùng (mã `request_id` duy nhất và kiểm tra một ảnh một khoản chi).

## Kiểm thử

`bash scripts/run_tests.sh` chạy test Python và ca demo của đề: sổ tháng 11 có 200.000, OCR đọc nhầm
hóa đơn 58.000 thành 88.000, người dùng sửa lại và xác nhận, tổng tháng phải là **258.000**.

## Ví dụ dùng lại sổ chi tiêu

Trang tổng quan, nút **Xuất CSV** tạo `so-chi-tieu-YYYY-MM.csv` (UTF-8, mở được bằng Excel và LibreOffice).
Đối chiếu một dòng bất kỳ với ảnh ở trang Giao dịch (cột Ảnh, bấm "Xem") và tổng tháng trên trang tổng quan.
Hoặc đọc bằng Python:

```python
import csv
with open("so-chi-tieu-2026-11.csv", encoding="utf-8-sig") as f:
    print(sum(int(r["Số tiền (đ)"]) for r in csv.DictReader(f)))
```

## An toàn

Mọi truy vấn dùng prepared statement; dữ liệu in ra HTML đều được escape; form POST có CSRF token;
tệp tải lên được kiểm tra nội dung thật (chỉ JPG/PNG, tối đa 5 MB), lưu ngoài thư mục web với tên do máy chủ đặt.
Ảnh công bố trong repo không chứa tên, số điện thoại, địa chỉ thật.

## Đóng góp và giấy phép

Xem `CONTRIBUTING.md`. Mã nguồn theo giấy phép MIT (`LICENSE`); giấy phép của thư viện và dữ liệu: `LICENSES.md`.
