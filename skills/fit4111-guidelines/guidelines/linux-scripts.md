# Quy Chuẩn Kịch Bản Vận Hành Linux (`scripts/*.sh`)

Tài liệu này quy định tiêu chuẩn viết và kiểm thử các tệp Shell Script trong thư mục `scripts/`, đảm bảo một nhóm khác hoặc giảng viên có thể tải mã nguồn về máy Linux trống và dựng chạy thành công từ CSDL rỗng chỉ bằng các lệnh trong `README.md`.

---

## 1. Quy tắc chung cho toàn bộ tệp `.sh`

1. **Dòng khai báo trình thông dịch & dừng khi gặp lỗi:**
   * Mọi tệp `.sh` phải bắt đầu bằng `#!/usr/bin/env bash` và thiết lập `set -euo pipefail` để dừng ngay lập tức nếu bất kỳ lệnh nào thất bại.
2. **Không phụ thuộc thư mục đứng khi gọi lệnh:**
   * Tự động xác định thư mục gốc dự án (`ROOT_DIR`) thay vì giả định người dùng đang đứng ở gốc kho mã:
     ```bash
     #!/usr/bin/env bash
     set -euo pipefail
     ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
     cd "$ROOT_DIR"
     ```
3. **Định dạng xuống dòng & quyền thực thi:**
   * Lưu tệp theo chuẩn xuống dòng **LF** (Unix), tuyệt đối không để CRLF của Windows.
   * Cấp quyền thực thi trước khi commit lên Git:
     ```bash
     chmod +x scripts/setup.sh scripts/run.sh scripts/test.sh
     ```
4. **Không sửa cứng đường dẫn cá nhân hay mật khẩu:**
   * Đọc toàn bộ thông số kết nối CSDL, cổng dịch vụ (`PYTHON_PORT`, `PHP_PORT`) và `PYTHON_SERVICE_URL` từ tệp `.env`.

---

## 2. Đặc tả từng tệp Script bắt buộc

### A. `scripts/setup.sh` — Cài đặt môi trường & Khởi tạo CSDL rỗng
Nhiệm vụ của kịch bản này là chuẩn bị đầy đủ điều kiện chạy từ trạng thái mới clone:
1. Kiểm tra sự tồn tại của các công cụ bắt buộc (`php`, `composer`, `python3`, `pip`, `mysql` hoặc `psql`); báo thông báo rõ ràng nếu thiếu công cụ nào.
2. Tự động tạo tệp `.env` từ `.env.example` nếu `.env` chưa tồn tại:
   ```bash
   if [ ! -f ".env" ]; then
     cp .env.example .env
     echo "[INFO] Da tao tep .env tu .env.example. Vui long kiem tra thong so ket noi CSDL."
   fi
