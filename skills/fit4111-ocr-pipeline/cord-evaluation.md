# Quy Chuẩn Dữ Liệu CORD & Đánh Giá Mô Hình OCR (`cord-evaluation.md`)

Tài liệu này quy định cách tổ chức tập dữ liệu hóa đơn tiếng Việt tham khảo cấu trúc trường của bộ dữ liệu **CORD** (Consolidated Receipt Dataset), quy tắc phân chia tập phát triển/kiểm thử và phương pháp đo độ chính xác riêng cho từng trường thông tin.

---

## 1. Tổ chức dữ liệu mẫu & Gắn nhãn (`data/sample/`)

### A. Tham chiếu cấu trúc trường CORD
Từ cấu trúc nhãn chi tiết của CORD (`store_info`, `date`, `total.total_price`), hệ thống chuẩn hóa về **3 trường bắt buộc** trong tệp `data/sample/ground_truth.csv`:

```csv
filename,split,store_name,purchase_date,total_amount,note
receipt_01.jpg,dev,Cửa hàng Tiện lợi WinMart+,2026-11-10,125000,Hóa đơn in nhiệt rõ nét
receipt_02.jpg,dev,Cà phê Highlands,2026-11-12,65000,Có dòng tiền khách đưa 100.000đ
receipt_03.jpg,test,Nhà thuốc Long Châu,2026-11-18,58000,Cửa hàng mới dùng cho tập test
receipt_04.jpg,test,Siêu thị Co.opmart,2026-11-20,342000,Cửa hàng mới - ảnh chụp hơi nghiêng
