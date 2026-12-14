---
name: fit4111-git
description: Quy chuẩn quản lý mã nguồn Git, phân chia công việc qua GitHub Issues, đặt tên nhánh, viết commit, duyệt chéo Pull Request và đóng gói GitHub Release cho nhóm 4 thành viên học phần FIT4111 (Đề tài 03).
---

# Quy Chuẩn Git & Phối Hợp Nhóm (FIT4111 — Đề tài 03)

Tài liệu này quy định quy trình làm việc bắt buộc trên kho `PTPMMNM-KHMT18-01-NHOM-9` nhằm đảm bảo tính minh bạch đóng góp cá nhân và chất lượng mã nguồn trước khi bàn giao chéo.

---

## 1. Quản lý công việc qua GitHub Issues

Mọi tính năng, lỗi hoặc tài liệu đều phải được khởi tạo bằng một **GitHub Issue** trước khi viết mã.

* **Cấu trúc tiêu đề Issue:** `[<Phân hệ>] <Mô tả ngắn gọn công việc>`
  * Ví dụ: `[Python OCR] Tách trường tổng tiền và xử lý dấu phân cách hàng nghìn`
  * Ví dụ: `[PHP Backend] Chống tạo bản ghi trùng lặp khi bấm Thử lại OCR`
* **Nhãn phân loại (Labels) bắt buộc:**
  * `database-devops`: CSDL, migration, seed, shell scripts (`.sh`), cấu hình môi trường.
  * `ocr-python`: Dịch vụ FastAPI, tiền xử lý ảnh, OCR tiếng Việt, unit test Python.
  * `backend-php`: Nghiệp vụ sổ chi tiêu, gọi API Python, upload ảnh, xuất CSV, integration test.
  * `frontend-ui`: Giao diện responsive Desktop/Mobile, form đối chiếu, hiển thị lỗi.
  * `data-docs`: Tập ảnh mẫu (CORD), che thông tin cá nhân (PII), đánh giá mô hình, `README.md`, tài liệu bản quyền.
* **Phân công (Assignees):** Gắn đúng 1 thành viên chịu trách nhiệm chính theo `TEAM_PLAN.md`.

---

## 2. Quy tắc đặt tên nhánh (Branching Strategy)

* **Bảo vệ nhánh `main`:** Tuyệt đối không commit hoặc push trực tiếp lên nhánh `main`. Nhánh `main` chỉ chứa mã nguồn đã chạy ổn định và vượt qua kiểm thử.
* **Cú pháp tên nhánh:** `<loại>/<số-issue>-<mô-tả-không-dấu-gạch-nối>`
  * `feat/`: Phát triển tính năng mới (ví dụ: `feat/05-ocr-extract-fields`, `feat/09-export-csv-utf8`).
  * `fix/`: Sửa lỗi logic hoặc giao diện (ví dụ: `fix/14-validate-negative-amount`).
  * `docs/`: Cập nhật tài liệu, sơ đồ kiến trúc, đánh giá mô hình (ví dụ: `docs/18-api-contract`).
  * `chore/`: Cấu hình CSDL, script chạy tự động, dọn dẹp kho mã (ví dụ: `chore/02-linux-setup-script`).

---

## 3. Quy chuẩn thông điệp Commit (Conventional Commits)

Mỗi commit cần gọn, tập trung vào một thay đổi logic duy nhất và tuân theo định dạng:

```text
<loại>(<phạm-vi>): <mô tả ngắn gọn hành động>
