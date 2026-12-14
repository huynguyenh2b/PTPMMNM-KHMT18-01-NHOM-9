# Hệ Thống Hóa Phân Công & Minh Chứng Đóng Góp Nhóm 9 (FIT4111)

Thư mục `contributions/` lưu trữ bản phân rã công việc chi tiết, phạm vi sở hữu mã nguồn và bảng theo dõi Issue/Pull Request của từng thành viên trong đồ án **Đề tài 03: Xây dựng sổ chi tiêu đọc hóa đơn từ ảnh**.

---

## 1. Nguyên tắc phân tách trách nhiệm (Code Ownership)

Để tránh xung đột mã nguồn (`merge conflict`) và bảo đảm mỗi thành viên có dấu ấn đóng góp độc lập trên lịch sử Git:

| Vai trò | Tệp theo dõi cá nhân | Thư mục & Tệp sở hữu chính | Người Review chéo |
| :--- | :--- | :--- | :--- |
| **Nhóm trưởng** | `nguyenhuy.md` | `database/`, `scripts/`, `app-php/src/OcrClient.php`, `docs/api-contract.md`, `docs/architecture.png`, `.env.example`, `.gitignore`, `README.md` | Thành viên 1 / Thành viên 2 |
| **Thành viên 1** | `caonguyen.md` | `service-python/app/`, `service-python/tests/`, `service-python/requirements.txt` | Nhóm trưởng |
| **Thành viên 2** | `hoangdiem.md` | `app-php/public/index.php`, `app-php/src/` (CRUD, Upload, CSV), `app-php/tests/`, `app-php/composer.json` | Thành viên 3 |
| **Thành viên 3** | `anhtu.md` | `app-php/templates/`, `app-php/public/assets/`, `data/sample/`, `docs/licenses-and-data.md` | Thành viên 2 |

---

## 2. Quy chuẩn ghi nhận đóng góp hợp lệ

Một đầu việc chỉ được tính là **hoàn thành** khi thỏa mãn đủ 4 điều kiện sau:
1. **Có GitHub Issue tương ứng:** Được tạo trước khi viết mã, gắn đúng nhãn phân hệ (`database-devops`, `ocr-python`, `backend-php`, `frontend-ui`, `data-docs`) và gán đúng người thực hiện.
2. **Phát triển trên nhánh riêng:** Tuân thủ đặt tên `feat/<issue>-<ten>`, `fix/<issue>-<ten>`, `docs/<issue>-<ten>`, `chore/<issue>-<ten>` (xem `skills/fit4111-git/SKILL.md`).
3. **Qua duyệt chéo Pull Request:** Có ít nhất 1 lượt **Approve** từ thành viên được phân công review chéo theo `skills/fit4111-review/SKILL.md` trước khi gộp vào `main`.
4. **Cập nhật bảng minh chứng:** Thành viên điền mã số Issue (`#...`), link PR (`#...`) và trạng thái vào tệp cá nhân của mình trong thư mục `contributions/`.

---

## 3. Lộ trình triển khai 4 giai đoạn (Milestones)

* **Giai đoạn 1 — Khởi tạo nền tảng & Hợp đồng giao tiếp:** Chốt lược đồ CSDL (`001_init.sql`, `001_seed.sql`), hợp đồng API JSON PHP↔Python (`docs/api-contract.md`), khung thư mục và quy chuẩn `skills/`.
* **Giai đoạn 2 — Phát triển độc lập hai phân hệ:**
  * Python OCR xây dựng pipeline tiền xử lý ảnh, nhận dạng chữ tiếng Việt và API `/v1/ocr/receipt`.
  * PHP Backend & UI xây dựng upload ảnh, màn hình đối chiếu song song, lưu khoản chi và xuất CSV.
* **Giai đoạn 3 — Tích hợp, Xử lý ngoại lệ & Đánh giá dữ liệu:** Nối luồng PHP↔Python, kiểm thử kịch bản tắt dịch vụ Python/timeout, ẩn danh PII bộ ảnh CORD và đo độ chính xác từng trường.
* **Giai đoạn 4 — Kiểm thử chéo Linux & Đóng gói Release:** Chạy toàn bộ `scripts/setup.sh`, `scripts/run.sh`, `scripts/test.sh` trên môi trường Linux sạch và phát hành tag `v1.0.0`.
