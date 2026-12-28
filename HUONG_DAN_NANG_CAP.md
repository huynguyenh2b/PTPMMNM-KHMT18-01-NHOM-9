# Hướng dẫn nâng cấp (đề 3 – Sổ chi tiêu OCR)

## Đã thay đổi những gì

**Python (`service-python/app/`)** – sửa lỗi quét thiếu/sai, thêm số lượng
| File | Việc đã làm |
|---|---|
| `textutil.py` (mới) | Xử lý số tiền/số lượng, sửa lỗi OCR đọc nhầm `O→0`, `l→1` |
| `line_parser.py` (mới) | Tách từng dòng món: **tên · SL · đơn giá · thành tiền**; hiểu `2 x 15.000`, `x3`, `1.` (số thứ tự), tên món và số nằm 2 dòng; tự sửa nhầm chữ số bằng phép nhân/tổng |
| `item_classifier.py` | Phân loại theo **từ nguyên vẹn**, cụm dài thắng cụm ngắn; mở rộng nhóm **Sinh hoạt** |
| `preprocess.py` | Phóng to, chỉnh nghiêng, nhị phân hóa thích nghi (chống bóng đổ), khử nhiễu → 3 phiên bản ảnh |
| `ocr_engine.py` | Chạy nhiều phiên bản/chế độ, chọn kết quả tốt nhất (ưu tiên khi tổng món = tổng hóa đơn) |
| `field_parser.py` | Không còn lấy nhầm "Tiền khách đưa" làm tổng; đọc ngày kiểu "Ngày 15 tháng 11 năm 2026" |
| `gemini_vision.py` | Ảnh 2048px, trả về SL/đơn giá, thử nhiều model, in rõ lỗi, tự đọc lại 1 lần nếu tổng món lệch tổng hóa đơn |
| `main.py`, `schemas.py` | Trả thêm `quantity`, `unit_price`, `items_sum`, `warnings` |

**Nguyên nhân quét thiếu ở bản cũ:** (1) lọc dòng bằng khớp *một phần từ* nên món như "Giò lụa", "Quần jean" bị coi là dòng rác; (2) đòi số tiền phải chia hết cho 100 và bỏ dòng đầu; (3) Gemini lỗi thì lặng lẽ chuyển sang Tesseract, ảnh bị thu nhỏ còn 1280px; (4) PHP chỉ chờ 15 giây nên quá hạn khi quét lâu; (5) lấy "Tiền mặt" làm Tổng.

**Database:** `database/migrations/002_expense_items.sql` – bảng `expense_items` (từng món), bỏ ràng buộc UNIQUE `expenses.receipt_id` để nhiều nhóm cùng trỏ về 1 ảnh hóa đơn, đảm bảo có đủ nhóm Sinh hoạt/Tiền điện/Tiền nước/Tiền nhà/Y tế/Phí liên lạc. Chạy lại nhiều lần vẫn an toàn.

**PHP / giao diện (`app-php/`)**
- `src/ExpenseItemRepository.php` (mới), `src/ExpenseRepository.php`, `public/index.php`
- `templates/category_detail.php` (mới): **Báo cáo → bấm nhóm (hoặc bấm lên biểu đồ tròn) → thấy ảnh hóa đơn + bảng món**
- `templates/upload.php`, `public/js/app.js`, `public/css/style.css`: mỗi dòng món có SL, đơn giá, thành tiền (sửa SL/đơn giá tự tính lại)
- Sửa lỗi cũ: ô tìm kiếm từ khóa ở trang Giao dịch không bao giờ khớp (`'\%'`), nay tìm cả theo tên món.

---

## Cách áp dụng (làm trong Ubuntu – mở **Terminal Ubuntu**, không phải Windows)

> Thay `~/PTPMMNM-KHMT18-01-NHOM-9-main` bằng thư mục dự án của bạn.

1. **Giải nén zip mới đè lên dự án** (hoặc copy các file ở bảng trên vào đúng chỗ). Đừng xóa file `.env` của bạn.
   ```bash
   cd ~
   unzip -o PTPMMNM-nang-cap.zip -d PTPMMNM-KHMT18-01-NHOM-9-main
   cd PTPMMNM-KHMT18-01-NHOM-9-main
   ```
2. **Sửa `.env`** (nếu chưa có dòng này thì thêm; nếu đang là `15` thì đổi thành `90`):
   ```bash
   nano .env      # sửa PYTHON_OCR_TIMEOUT=90, lưu: Ctrl+O, Enter, thoát: Ctrl+X
   ```
   Muốn quét chính xác nhất: lấy khóa miễn phí tại https://aistudio.google.com/apikey và thêm dòng `GEMINI_API_KEY=khóa_của_bạn`. Nếu model mặc định không dùng được thì thêm `GEMINI_MODEL=gemini-2.5-flash`.
3. **Nâng cấp database** (giữ nguyên dữ liệu cũ):
   ```bash
   chmod +x scripts/*.sh
   ./scripts/migrate.sh
   ```
4. **Cài lại thư viện Python** (không có thư viện mới, chỉ để chắc chắn):
   ```bash
   service-python/.venv/bin/pip install -r service-python/requirements.txt
   ```
5. **Chạy**: `./scripts/run.sh` (như trước) rồi mở `http://localhost:8080`.
   Nếu dịch vụ đang chạy từ trước, hãy tắt (Ctrl+C) và chạy lại để nhận code mới.

## Cách dùng chức năng mới
1. **Quét hóa đơn** → chọn ảnh → bảng món hiện **Tên · SL · Đơn giá · Thành tiền · Nhóm**. Thanh cảnh báo cho biết có lệch tổng/thiếu món không; sửa tay nếu cần.
2. Giữ ô "Tự động tách & lưu các món vào từng mục" → **Xác nhận & Lưu**.
3. **Báo cáo** → bấm một nhóm (ví dụ *Ăn uống*, *Sinh hoạt*) hoặc bấm vào lát biểu đồ tròn → xem từng hóa đơn của nhóm: **ảnh hóa đơn (bấm để phóng to) + bảng các món**, và mục xổ xuống "các món khác trong cùng hóa đơn".
4. Hóa đơn đã lưu từ trước chưa có bảng món riêng: trang chi tiết sẽ lấy tạm từ kết quả quét gốc (ghi chú nhỏ bên dưới bảng).

## Chạy kiểm thử
```bash
cd service-python && .venv/bin/python -m pytest tests -q      # 10 test Python
cd ../app-php && php tests/DemoFlowTest.php                   # luồng PHP-Python-DB
```

## Lưu ý trung thực
- Tesseract (không cần mạng) đọc tốt ảnh rõ, thẳng, chữ in; ảnh chụp mờ/nhiễu nặng vẫn có thể đọc sai số — khi đó hệ thống hiện cảnh báo "lệch tổng" để bạn đối chiếu. Dùng Gemini sẽ chính xác hơn rõ rệt.
- Phần gọi Gemini chưa thể chạy thử thật trong môi trường làm việc (không có khóa/mạng); logic chuẩn hóa kết quả đã được kiểm thử offline. Nếu lỗi, log của dịch vụ Python in dòng `[GeminiVision] ... HTTP <mã>: ...` cho biết nguyên nhân.
