<?php
declare(strict_types=1);

$rootDir = dirname(__DIR__, 2);
$appDir  = dirname(__DIR__);

require_once $appDir . '/src/Config.php';
require_once $appDir . '/src/Database.php';
require_once $appDir . '/src/OcrClient.php';
require_once $appDir . '/src/ReceiptRepository.php';
require_once $appDir . '/src/ExpenseRepository.php';

Config::load($rootDir . '/.env');
$pdo         = Database::getConnection();
$receiptRepo = new ReceiptRepository($pdo);
$expenseRepo = new ExpenseRepository($pdo);

function assertTrue(bool $cond, string $msg): void {
    if (!$cond) {
        fwrite(STDERR, "[FAIL] {$msg}\n");
        exit(1);
    }
    echo "[PASS] {$msg}\n";
}

// 1. Kiểm tra kiểm định dữ liệu đầu vào sai định dạng
$invalid = ExpenseRepository::validatePayload([
    'store_name'    => 'Test',
    'purchase_date' => '2026-02-31',
    'total_amount'  => '-5000',
    'category_id'   => 1,
]);
assertTrue(isset($invalid['errors']['purchase_date']), 'Chặn ngày không hợp lệ (31/02)');
assertTrue(isset($invalid['errors']['total_amount']), 'Chặn tổng tiền âm / sai định dạng');

// 2. Xác nhận tổng tháng 2026-11 ban đầu đang là 200.000 đ
$before = $expenseRepo->summaryByMonth('2026-11');
assertTrue($before['total'] === 200000, 'Tổng chi tháng 2026-11 ban đầu = 200.000 đ');

// 3. Tải ảnh hóa đơn và gọi trực tiếp dịch vụ Python OCR (trả về 88.000 đ)
$sampleImg = $rootDir . '/data/sample/images/hd_demo_ocr_88k.png';
$uuid = 'test-demo-' . bin2hex(random_bytes(4));
$receiptId = $receiptRepo->createUpload($uuid, [
    'file_path'         => 'hd_demo_ocr_88k.png',
    'original_filename' => 'hd_demo_ocr_88k.png',
    'mime_type'         => 'image/png',
    'file_size'         => filesize($sampleImg),
]);

$ocrRes = OcrClient::callOcr($uuid, $receiptId, $sampleImg, 'image/png');
assertTrue($ocrRes['ok'] === true, 'PHP gọi dịch vụ Python OCR thành công (HTTP 200) - ' . ($ocrRes['error'] ?? ''));
assertTrue(($ocrRes['data']['fields']['total_amount'] ?? null) === 88000, 'Python OCR đọc ra số tiền nhầm 88.000 đ');
$receiptRepo->markCompleted($receiptId, $ocrRes['data']);

// 4. Trước khi người dùng xác nhận, tổng tháng 2026-11 vẫn phải giữ nguyên 200.000 đ
$mid = $expenseRepo->summaryByMonth('2026-11');
assertTrue($mid['total'] === 200000, 'Chưa xác nhận lưu -> tổng tháng vẫn giữ nguyên 200.000 đ');

// 5. Người dùng sửa từ 88.000 đ xuống 58.000 đ và xác nhận lưu
$valid = ExpenseRepository::validatePayload([
    'store_name'    => $ocrRes['data']['fields']['store_name'] ?? 'CUA HANG TIEN LOI ABC',
    'purchase_date' => '2026-11-20',
    'total_amount'  => '58000',
    'category_id'   => 3,
    'note'          => 'Ca kiểm thử tự động bảo vệ',
]);
assertTrue(empty($valid['errors']), 'Dữ liệu sau khi sửa 58.000 đ hợp lệ');
$expenseId = $expenseRepo->create($valid['clean'], $receiptId);

// 6. Kiểm tra tổng tháng cập nhật chính xác thành 258.000 đ
$after = $expenseRepo->summaryByMonth('2026-11');
assertTrue($after['total'] === 258000, 'Sau khi sửa 88.000 -> 58.000 và lưu: tổng tháng = 258.000 đ');

// Dọn dẹp bản ghi test để trả CSDL về đúng trạng thái mẫu 200.000 đ
$expenseRepo->delete($expenseId);
$pdo->prepare('DELETE FROM receipt_uploads WHERE id = :id')->execute([':id' => $receiptId]);
echo "\n=== HOAN THANH TOAN BO CA KIEM THU BAO VE PHP-PYTHON ===\n";
