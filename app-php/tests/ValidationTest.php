<?php
declare(strict_types=1);

$appDir = dirname(__DIR__);
require_once $appDir . '/src/ExpenseRepository.php';
require_once $appDir . '/src/FileValidator.php';

function assertCase(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "[FAIL] {$message}\n");
        exit(1);
    }
    echo "[PASS] {$message}\n";
}

$ok = ExpenseRepository::validatePayload([
    'store_name'    => 'Tạp hóa cô Ba',
    'purchase_date' => '2026-11-20',
    'total_amount'  => '58.000',
    'category_id'   => 2,
    'note'          => 'Khoản chi thủ công',
]);
assertCase(empty($ok['errors']), 'Chấp nhận payload hợp lệ có định dạng tiền 58.000');
assertCase($ok['clean']['total_amount'] === 58000, 'Chuẩn hóa total_amount thành int 58000');

$badDate = ExpenseRepository::validatePayload([
    'store_name'    => 'Test',
    'purchase_date' => '2026-02-31',
    'total_amount'  => '20000',
    'category_id'   => 1,
]);
assertCase(isset($badDate['errors']['purchase_date']), 'Chặn ngày 2026-02-31');

$badMoney = ExpenseRepository::validatePayload([
    'store_name'    => 'Test',
    'purchase_date' => '2026-11-15',
    'total_amount'  => '-5000',
    'category_id'   => 0,
]);
assertCase(isset($badMoney['errors']['total_amount']), 'Chặn tổng tiền âm');
assertCase(isset($badMoney['errors']['category_id']), 'Chặn category_id <= 0');

$tmpBad = tempnam(sys_get_temp_dir(), 'val_');
file_put_contents($tmpBad, "<?php echo 'not-an-image';");
$threw = false;
try {
    FileValidator::validateAndStore([
        'name'     => 'shell.php',
        'type'     => 'application/octet-stream',
        'tmp_name' => $tmpBad,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmpBad),
    ], sys_get_temp_dir() . '/fit4111_test_uploads');
} catch (RuntimeException) {
    $threw = true;
} finally {
    @unlink($tmpBad);
}
assertCase($threw, 'FileValidator từ chối tệp không phải ảnh hợp lệ');

echo "\n=== VALIDATION TEST PASSED ===\n";
