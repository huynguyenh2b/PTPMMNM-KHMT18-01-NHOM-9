# Hướng dẫn đóng góp & Quy trình làm việc nhóm (FIT4111)

## 1. Quy trình chuẩn (Issue -> Branch -> PR -> Review -> Merge)
1. **Tạo Issue:** Mô tả rõ tính năng hoặc lỗi (kèm dữ liệu đầu vào, kết quả thực tế và kết quả mong đợi), gắn người phụ trách (`Assignee`).
2. **Tạo nhánh riêng từ `main`:**
   ```bash
   git switch main
   git pull --ff-only
   git switch -c fix/<so-issue>-mo-ta-ngan

cat << 'EOF' >> app-php/tests/ValidationTest.php
<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/ExpenseRepository.php';

$res = ExpenseRepository::validatePayload([
    'store_name'    => 'Cua hang ABC',
    'purchase_date' => '2026-11-20',
    'total_amount'  => '58k',
    'category_id'   => 1,
]);

if (!isset($res['errors']['total_amount'])) {
    fwrite(STDERR, "[FAIL] Phai chan tong tien chua ky tu chu (58k)\n");
    exit(1);
}
echo "[PASS] Chan thanh cong tong tien sai dinh dang (58k)\n";
