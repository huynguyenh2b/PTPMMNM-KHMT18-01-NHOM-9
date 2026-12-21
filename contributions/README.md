# Hệ Thống Hóa Phân Công & Minh Chứng Đóng Góp Nhóm 9 (FIT4111)

Thư mục `contributions/` lưu trữ bản phân rã công việc chi tiết, phạm vi sở hữu mã nguồn và bảng theo dõi Issue/Pull Request của 4 thành viên trong đồ án **FIT4111 Chủ đề 03: Xây dựng sổ chi tiêu đọc hóa đơn từ ảnh (Receipt OCR Expense Tracker)**.

---

## 1. Nguyên tắc phân tách trách nhiệm (Code Ownership)

Để tránh xung đột mã nguồn (`merge conflict`) và bảo đảm mỗi thành viên có minh chứng đóng góp độc lập trên lịch sử Git:

| Vai trò | Thành viên | Tệp cá nhân | Thư mục & Tệp sở hữu chính | Review chéo |
| :--- | :--- | :--- | :--- | :--- |
| **Nhóm trưởng** | Nguyễn Huy | `nguyenhuy.md` | `database/`, `scripts/`, `app-php/src/OcrClient.php`, `docs/api-contract.md`, `docs/architecture.md`, `.env.example`, `.gitignore`, `README.md` | Cao Nguyên / Hoàng Diễm |
| **Thành viên 1** | Cao Nguyên | `caonguyen.md` | `service-python/app/`, `service-python/tests/`, `service-python/requirements.txt` | Nguyễn Huy |
| **Thành viên 2** | Hoàng Diễm | `hoangdiem.md` | `app-php/public/index.php`, `app-php/public/image.php`, `app-php/src/` (CRUD, Thống kê, Bảo mật CSRF, CSV) | Anh Tú |
| **Thành viên 3** | Anh Tú | `anhtu.md` | `app-php/templates/`, `app-php/public/css/`, `app-php/public/js/`, `data/sample/`, `docs/evaluation-report.md`, `docs/licenses-and-sources.md` | Hoàng Diễm |

---

## 2. Quy chuẩn ghi nhận đóng góp hợp lệ

Một đầu việc được tính là **hoàn thành** khi thỏa mãn đủ 4 điều kiện:
1. **Có GitHub Issue tương ứng:** Gắn đúng nhãn phân hệ (`database-devops`, `ocr-python`, `backend-php`, `frontend-ui`, `data-docs`) và gán người thực hiện.
2. **Phát triển trên nhánh riêng:** Đặt tên theo quy chuẩn `feat/...`, `fix/...`, `docs/...`, `chore/...`.
3. **Qua duyệt chéo Pull Request:** Có tối thiểu 1 lượt **Approve** từ thành viên review chéo trước khi gộp vào `main`.
4. **Cập nhật bảng minh chứng:** Điền mã Issue (`#...`), mã PR (`#...`) và trạng thái vào tệp cá nhân trong `contributions/`.

---

## 3. Lộ trình triển khai 4 giai đoạn

* **Giai đoạn 1 — Nền tảng & Hợp đồng giao tiếp:** Chốt lược đồ CSDL (`database/migrations/`, `001_seed.sql`), hợp đồng API JSON PHP↔Python (`docs/api-contract.md`), kiến trúc (`docs/architecture.md`) và script Linux (`scripts/`).
* **Giai đoạn 2 — Phát triển hai phân hệ độc lập:**
  * Python OCR xây dựng pipeline Hybrid OCR (**Gemini 3.5 Flash Lite Vision** + **Tesseract Offline**), tách món & phân loại 10 nhóm chi tiêu.
  * PHP Backend & UI xây dựng tải ảnh, đối chiếu song song, nhập thủ công, lịch chi tiêu, Dashboard Chart.js và xuất CSV.
* **Giai đoạn 3 — Tích hợp, Bảo mật & Đánh giá CORD:** Nối luồng PHP↔Python, bổ sung CSRF Token, chống CSV Injection, đánh chỉ mục MySQL, che mờ PII bộ ảnh mẫu và chạy so sánh độ chính xác (`evaluate_compare.py`).
* **Giai đoạn 4 — Kiểm thử chéo Linux & Đóng gói Release:** Chạy sạch `./scripts/setup.sh`, `./scripts/seed.sh`, `./scripts/test.sh`, `./scripts/run.sh` trên Ubuntu/WSL2 và phát hành GitHub Release `v1.0.0`.
