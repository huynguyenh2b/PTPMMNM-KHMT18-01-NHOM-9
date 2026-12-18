<?php
declare(strict_types=1);

$rootDir = dirname(__DIR__, 2);
$appDir  = dirname(__DIR__);

require_once $appDir . '/src/Config.php';
require_once $appDir . '/src/Database.php';
require_once $appDir . '/src/FileValidator.php';
require_once $appDir . '/src/OcrClient.php';
require_once $appDir . '/src/CategoryRepository.php';
require_once $appDir . '/src/ReceiptRepository.php';
require_once $appDir . '/src/ExpenseRepository.php';
require_once $appDir . '/src/CsvExporter.php';

Config::load($rootDir . '/.env');
$pdo          = Database::getConnection();
$categoryRepo = new CategoryRepository($pdo);
$receiptRepo  = new ReceiptRepository($pdo);
$expenseRepo  = new ExpenseRepository($pdo);
$uploadDir    = $appDir . '/storage/uploads';

$action       = $_GET['action'] ?? '';
$page         = $_GET['page'] ?? 'dashboard';
$flashSuccess = $_GET['ok'] ?? '';
$flashError   = $_GET['err'] ?? '';
$errors       = [];
$formData     = [];
$receipt      = null;
$missingFields = [];
$editing      = null;

function redirectTo(string $url): never {
    header('Location: ' . $url);
    exit;
}

// --- XỬ LÝ ACTION ---
if ($action === 'export_csv') {
    $month = $_GET['month'] ?? '';
    $catId = (int)($_GET['category_id'] ?? 0);
    $rows  = $expenseRepo->list($month !== '' ? $month : null, $catId > 0 ? $catId : null);
    $fname = 'so_chi_tieu_' . ($month !== '' ? $month : 'tat_ca') . '.csv';
    CsvExporter::streamExpenses($rows, $fname);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'upload_ocr') {
        try {
            $maxMb = (int)Config::get('UPLOAD_MAX_SIZE_MB', '5');
            $meta  = FileValidator::validateAndStore($_FILES['receipt_image'] ?? [], $uploadDir, $maxMb);
            $uuid  = 'req-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
            $rid   = $receiptRepo->createUpload($uuid, $meta);

            $res = OcrClient::callOcr($uuid, $rid, $uploadDir . '/' . $meta['file_path'], $meta['mime_type']);
            if ($res['ok']) {
                $receiptRepo->markCompleted($rid, $res['data']);
            } else {
                $receiptRepo->markFailed($rid, $res['error']);
            }
            redirectTo('/?page=upload&receipt_id=' . $rid);
        } catch (Throwable $e) {
            redirectTo('/?page=upload&err=' . urlencode($e->getMessage()));
        }
    }

    if ($action === 'retry_ocr') {
        $rid = (int)($_POST['receipt_id'] ?? 0);
        $rec = $receiptRepo->findById($rid);
        if (!$rec) {
            redirectTo('/?page=upload&err=' . urlencode('Không tìm thấy bản ghi hóa đơn để thử lại.'));
        }
        $res = OcrClient::callOcr(
            $rec['request_uuid'],
            (int)$rec['id'],
            $uploadDir . '/' . $rec['file_path'],
            $rec['mime_type']
        );
        if ($res['ok']) {
            $receiptRepo->markCompleted($rid, $res['data']);
            redirectTo('/?page=upload&receipt_id=' . $rid . '&ok=' . urlencode('Đã nhận dạng lại hóa đơn thành công.'));
        } else {
            $receiptRepo->markFailed($rid, $res['error']);
            redirectTo('/?page=upload&receipt_id=' . $rid);
        }
    }

    if ($action === 'confirm_receipt') {
        $rid = (int)($_POST['receipt_id'] ?? 0);
        $receipt = $receiptRepo->findById($rid);
        $check = ExpenseRepository::validatePayload($_POST);
        $errors = $check['errors'];
        $formData = $_POST;

        if (!$receipt) {
            $flashError = 'Hóa đơn không tồn tại.';
            $page = 'upload';
        } elseif (!empty($errors)) {
            $page = 'upload';
            $flashError = 'Vui lòng kiểm tra lại các trường bị báo lỗi bên dưới.';
        } else {
            try {
                $expenseRepo->create($check['clean'], $rid);
                $m = substr($check['clean']['purchase_date'], 0, 7);
                redirectTo('/?page=dashboard&month=' . urlencode($m) . '&ok=' . urlencode('Đã xác nhận và lưu khoản chi vào sổ tháng ' . $m . '.'));
            } catch (Throwable $e) {
                $page = 'upload';
                $flashError = $e->getMessage();
            }
        }
    }

    if ($action === 'create_manual') {
        $check = ExpenseRepository::validatePayload($_POST);
        $errors = $check['errors'];
        $formData = $_POST;
        if (!empty($errors)) {
            $page = 'manual';
            $flashError = 'Vui lòng kiểm tra lại các trường bị báo lỗi.';
        } else {
            $expenseRepo->create($check['clean'], null);
            $m = substr($check['clean']['purchase_date'], 0, 7);
            redirectTo('/?page=dashboard&month=' . urlencode($m) . '&ok=' . urlencode('Đã thêm khoản chi thủ công thành công.'));
        }
    }

    if ($action === 'update_expense') {
        $id = (int)($_POST['id'] ?? 0);
        $editing = $expenseRepo->findById($id);
        $check = ExpenseRepository::validatePayload($_POST);
        $errors = $check['errors'];
        $formData = $_POST;
        if (!$editing) {
            redirectTo('/?page=expenses&err=' . urlencode('Không tìm thấy giao dịch.'));
        } elseif (!empty($errors)) {
            $page = 'edit_expense';
            $flashError = 'Vui lòng kiểm tra lại các trường bị báo lỗi.';
        } else {
            $expenseRepo->update($id, $check['clean']);
            $m = substr($check['clean']['purchase_date'], 0, 7);
            redirectTo('/?page=expenses&month=' . urlencode($m) . '&ok=' . urlencode('Đã cập nhật giao dịch #' . $id . '.'));
        }
    }

    if ($action === 'delete_expense') {
        $id = (int)($_POST['id'] ?? 0);
        $m  = $_POST['month'] ?? '';
        $expenseRepo->delete($id);
        redirectTo('/?page=expenses&month=' . urlencode($m) . '&ok=' . urlencode('Đã xóa giao dịch #' . $id . '.'));
    }

    if ($action === 'create_category') {
        try {
            $categoryRepo->create((string)($_POST['name'] ?? ''));
            redirectTo('/?page=categories&ok=' . urlencode('Đã thêm nhóm chi tiêu mới.'));
        } catch (Throwable $e) {
            redirectTo('/?page=categories&err=' . urlencode('Không thể thêm nhóm (có thể tên nhóm đã tồn tại).'));
        }
    }
}

// --- CHUẨN BỊ DỮ LIỆU HIỂN THỊ ---
$categories = $categoryRepo->all();

if ($page === 'dashboard') {
    $month = $_GET['month'] ?? '2026-11';
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = '2026-11';
    }
    $summary      = $expenseRepo->summaryByMonth($month);
    $pageTitle    = 'Tổng hợp tháng ' . $month;
    $templateFile = $appDir . '/templates/dashboard.php';
} elseif ($page === 'upload') {
    if ($receipt === null && !empty($_GET['receipt_id'])) {
        $receipt = $receiptRepo->findById((int)$_GET['receipt_id']);
        if ($receipt && !empty($receipt['raw_ocr_json'])) {
            $decoded = json_decode($receipt['raw_ocr_json'], true);
            $formData = [
                'store_name'    => $decoded['fields']['store_name'] ?? '',
                'purchase_date' => $decoded['fields']['purchase_date'] ?? '',
                'total_amount'  => $decoded['fields']['total_amount'] ?? '',
                'category_id'   => 1,
                'note'          => '',
            ];
            $missingFields = $decoded['missing_fields'] ?? [];
        }
    }
    $pageTitle    = 'Đọc hóa đơn từ ảnh';
    $templateFile = $appDir . '/templates/upload.php';
} elseif ($page === 'manual') {
    $pageTitle    = 'Nhập thủ công';
    $templateFile = $appDir . '/templates/manual_expense.php';
} elseif ($page === 'edit_expense') {
    if ($editing === null) {
        $editing = $expenseRepo->findById((int)($_GET['id'] ?? 0));
        if (!$editing) {
            redirectTo('/?page=expenses&err=' . urlencode('Không tìm thấy giao dịch.'));
        }
        $formData = $editing;
    }
    $pageTitle    = 'Sửa giao dịch #' . (int)$editing['id'];
    $templateFile = $appDir . '/templates/manual_expense.php';
} elseif ($page === 'expenses') {
    $filterMonth    = $_GET['month'] ?? '2026-11';
    $filterCategory = (int)($_GET['category_id'] ?? 0);
    $expenses       = $expenseRepo->list($filterMonth !== '' ? $filterMonth : null, $filterCategory > 0 ? $filterCategory : null);
    $filteredTotal  = array_sum(array_map(fn($r) => (int)$r['total_amount'], $expenses));
    $pageTitle      = 'Danh sách giao dịch';
    $templateFile   = $appDir . '/templates/expenses.php';
} elseif ($page === 'categories') {
    $pageTitle    = 'Quản lý nhóm chi';
    $templateFile = $appDir . '/templates/categories.php';
} else {
    redirectTo('/?page=dashboard');
}

require $appDir . '/templates/layout.php';
