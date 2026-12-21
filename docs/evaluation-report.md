# Báo Cáo Đánh Giá: Tesseract Offline vs. Gemini Vision

- **Mã đầu việc:** TV3-05 (`#24`)
- **Người thực hiện:** Phạm Anh Tú (TV3)
- **Người review chéo:** Hoàng Diễm (TV2)
- **Script đánh giá:** `service-python/tests/evaluate_compare.py`
- **Tập dữ liệu:** `data/sample/` (bộ hóa đơn CORD đã che mờ PII + tập `held-out` cửa hàng mới)

---

## 1. Mục tiêu & Giao thức đánh giá

Báo cáo so sánh hai đường dẫn trích xuất hóa đơn theo **Exact-Match Accuracy** sau chuẩn hóa nhẹ (trim khoảng trắng, hạ chữ thường cho tên cửa hàng, chuẩn hóa ngày `YYYY-MM-DD`, ép số thập phân cho tổng tiền):

- `store_name`: Tên cửa hàng / đơn vị bán.
- `purchase_date`: Ngày mua hàng.
- `total_amount`: Tổng thanh toán cuối cùng.

> **Lưu ý:** Các giá trị số trong bảng dưới đây là **placeholder/mẫu minh họa** — cập nhật lại sau khi chạy `python service-python/tests/evaluate_compare.py --output docs/evaluation-report.json`.

---

## 2. Kết quả tổng quan (Exact-Match Accuracy)

| Trường trích xuất | Tesseract Offline | Gemini Vision | Chênh lệch (Gemini - Tesseract) |
| :--- | :---: | :---: | :---: |
| `store_name` | `0.00%` *(TBD)* | `0.00%` *(TBD)* | `+0.00%` |
| `purchase_date` | `0.00%` *(TBD)* | `0.00%` *(TBD)* | `+0.00%` |
| `total_amount` | `0.00%` *(TBD)* | `0.00%` *(TBD)* | `+0.00%` |
| **Overall (3/3 trường đúng)** | `0.00%` *(TBD)* | `0.00%` *(TBD)* | `+0.00%` |

### 2.1. Phân tách theo tập (`sample` vs. `held-out`)

| Tập dữ liệu | Số mẫu | Tesseract Overall | Gemini Overall | Ghi chú |
| :--- | :---: | :---: | :---: | :--- |
| `sample` (CORD) | `N/A` | `TBD` | `TBD` | Đã che mờ SĐT, tên khách, QR/thẻ cá nhân |
| `held-out` (cửa hàng mới) | `N/A` | `TBD` | `TBD` | Kiểm tra khả năng tổng quát hóa layout lạ |

---

## 3. Phân tích ca lỗi điển hình

### 3.1. Tesseract Offline
- **Sai định dạng ngày / thiếu số:** Dễ nhầm `DD/MM/YYYY` với `MM/DD/YYYY` hoặc mất ký tự phân cách khi hóa đơn nghiêng/mờ.
- **Nhầm lẫn số & ký tự ở `total_amount`:** Dễ đọc nhầm `0`/`O`, `5`/`S`, dấu phẩy/chấm nghìn ở hóa đơn in nhiệt kém tương phản.
- **Đứt gãy `store_name` ở tập `held-out`:** Logo cách điệu hoặc font trang trí khiến OCR trả về chuỗi nhiễu, không khớp ground truth.

### 3.2. Gemini Vision
- **Lệch chuẩn ngày hoặc quy ước tiền tệ:** Đôi khi giữ nguyên định dạng gốc của hóa đơn thay vì ép về chuẩn chung nếu prompt thiếu ràng buộc.
- **Nhầm tổng phụ (subtotal) với tổng cuối (`total_amount`):** Xảy ra khi hóa đơn có nhiều dòng giảm giá/thuế/phí dịch vụ hoặc bị cắt mép dưới.
- **Biến thể tên thương hiệu:** Trả về tên đầy đủ/chi nhánh thay vì tên rút gọn trong nhãn ground truth nếu chưa chuẩn hóa alias.

---

## 4. Hạn chế & Khuyến nghị cải thiện

1. **Chuẩn hóa ground truth & evaluator:** Bổ sung `alias` cho `store_name` và quy tắc parse tiền tệ rõ ràng trong `evaluate_compare.py`.
2. **Tiền xử lý ảnh cho đường offline:** Deskew, tăng tương phản và crop vùng header/footer trước khi gọi Tesseract.
3. **Chiến lược fallback:** Dùng Tesseract Offline cho môi trường không mạng/tiết kiệm chi phí, bật Gemini Vision cho mẫu `held-out` hoặc ca có độ tin cậy thấp.

---

## 5. Cách tái lập kết quả

```bash
# Chạy từ thư mục gốc repo (sau khi cấu hình .env)
python service-python/tests/evaluate_compare.py \
  --sample-dir data/sample \
  --held-out-dir data/held-out \
  --report docs/evaluation-report.md
