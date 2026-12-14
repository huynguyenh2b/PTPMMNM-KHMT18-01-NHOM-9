---
name: fit4111-review
description: Danh sách kiểm tra (checklist) bắt buộc khi duyệt chéo Pull Request giữa 4 thành viên đối với dịch vụ Python OCR, Backend PHP, CSDL, giao diện responsive và dữ liệu mẫu (FIT4111 — Đề tài 03).
---

# Quy Chuẩn Duyệt Chéo Mã Nguồn (Code Review — FIT4111)

Tài liệu này cung cấp bộ tiêu chí bắt buộc cho người thực hiện **Code Review** trước khi phê duyệt (Approve) và gộp (Merge) bất kỳ Pull Request nào vào nhánh `main` của kho `PTPMMNM-KHMT18-01-NHOM-9`.

---

## 1. Quy tắc Review chéo bắt buộc

* **Không tự duyệt mã của mình:** Người tạo Pull Request không được phép tự bấm Approve hoặc Merge PR của chính mình.
* **Đúng cặp phân công theo `TEAM_PLAN.md`:**
  * PR của **Thành viên 1** (`service-python/`) $\rightarrow$ **Nhóm trưởng** review.
  * PR của **Thành viên 2** (`app-php/src/`, `app-php/tests/`) $\rightarrow$ **Thành viên 3** review.
  * PR của **Thành viên 3** (`app-php/templates/`, `data/`, `docs/`) $\rightarrow$ **Thành viên 2** review.
  * PR của **Nhóm trưởng** (`database/`, `scripts/`, tài liệu gốc) $\rightarrow$ **Thành viên 1** hoặc **Thành viên 2** review.

---

## 2. Checklist kiểm tra chung cho mọi Pull Request

* [ ] PR có liên kết tới một GitHub Issue cụ thể (`Closes #<số-issue>`).
* [ ] Mã nguồn nằm đúng thư mục phân công, không sửa đè ngoài phạm vi nhiệm vụ nếu chưa thống nhất.
* [ ] Không chứa tệp nhạy cảm (`.env`), khóa bí mật, hoặc tệp tạm (`vendor/`, `__pycache__/`, `.venv/`, ảnh thử nghiệm trong `uploads/`).
* [ ] Không chứa đường dẫn tuyệt đối của máy cá nhân (ví dụ `C:\Users\...` hoặc `/home/ten_ca_nhan/...`).
* [ ] Toàn bộ kiểm thử hiện có (`scripts/test.sh`) vẫn chạy xanh sau khi áp dụng thay đổi.

---

## 3. Checklist chuyên sâu theo từng phân hệ

### A. Khi Review dịch vụ Python (`service-python/`)
* [ ] Endpoint `POST /v1/ocr/receipt` trả về đúng cấu trúc JSON chuẩn (`request_id`, `status`, `fields`, `missing_or_invalid`, `model_version`).
* [ ] Bắt lỗi an toàn khi ảnh mờ, thiếu trường hoặc định dạng ngày/tiền không hợp lệ; trả cờ `missing` / `invalid_format` thay vì gây lỗi sập máy chủ (HTTP 500).
* [ ] Đã loại trừ các dòng `"TIỀN KHÁCH ĐƯA"`, `"TIỀN THỪA"` khi bóc tách `total_amount`.
* [ ] Có unit test tương ứng trong `service-python/tests/` cho logic mới thêm vào.

### B. Khi Review Backend PHP & CSDL (`app-php/src/`, `database/`)
* [ ] 100% truy vấn CSDL sử dụng PDO Prepared Statements (`prepare()` + `execute()`), không nối chuỗi biến trực tiếp vào câu SQL.
* [ ] Đảm bảo quy tắc nghiệp vụ: kết quả OCR nháp (`pending`) **không** được cộng vào tổng tháng/nhóm cho tới khi người dùng bấm **Xác nhận lưu**.
* [ ] Xử lý trọn vẹn kịch bản dịch vụ Python tắt hoặc quá thời gian chờ (`timeout`): giữ nguyên ảnh gốc, hiển thị nút **Thử lại** (gửi lại đúng `request_id` để chống trùng lặp) và nút **Nhập tay**.
* [ ] Kiểm tra dữ liệu phía máy chủ (`server-side validation`): từ chối số tiền $\le 0$ hoặc ngày tháng sai định dạng `YYYY-MM-DD`.
* [ ] Tệp xuất CSV dùng mã hóa **UTF-8 có BOM** (`\xEF\xBB\xBF`) và có tổng số tiền khớp 100% với số liệu hiển thị trên trang web.

### C. Khi Review Giao diện (`app-php/templates/`, `app-php/public/`)
* [ ] Trên màn hình máy tính (`desktop`): ảnh hóa đơn và 3 ô nhập liệu (`Cửa hàng`, `Ngày mua`, `Tổng tiền`) hiển thị song song cạnh nhau.
* [ ] Trên màn hình điện thoại (`mobile`): tự động xếp dọc 1 cột, không bị tràn ngang, hiển thị đủ nút xác nhận.
* [ ] Mọi ô nhập đều có `<label>` gắn `for="..."` rõ ràng, thao tác được bằng phím `Tab` và `Enter`.
* [ ] Khi có lỗi nhập liệu, thông báo lỗi hiển thị ngay cạnh ô bị lỗi và giữ nguyên giá trị các ô hợp lệ đã nhập.

### D. Khi Review Dữ liệu mẫu & Tài liệu (`data/`, `docs/`, `scripts/`)
* [ ] Toàn bộ ảnh hóa đơn trong `data/sample/receipts/` đã được kiểm tra kỹ và che mờ 100% thông tin cá nhân (SĐT, tên khách, số thẻ/tài khoản, mã QR cá nhân).
* [ ] Script `.sh` sử dụng chuẩn xuống dòng **LF**, có `set -euo pipefail` và chạy được từ CSDL rỗng.

---

## 4. Quy chuẩn phản hồi khi Review

* Nếu phát hiện lỗi hoặc thiếu sót: chọn **Request changes**, chỉ rõ tệp, dòng mã và lý do cần sửa (ví dụ: *"Dòng 45 `OcrClient.php` chưa truyền lại `request_id` cũ khi bấm Thử lại, dễ tạo bản ghi trùng"*).
* Nếu đạt toàn bộ tiêu chí: chọn **Approve** và ghi ngắn gọn kịch bản đã kiểm thử thực tế trước khi merge.
