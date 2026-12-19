<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

$action        = $_GET['action'] ?? '';
$page          = $_GET['page'] ?? 'dashboard';
$flashSuccess  = $_GET['ok'] ?? '';
$flashError    = $_GET['err'] ?? '';
$errors        = [];
$formData      = [];
$receipt       = null;
$missingFields = [];
$detectedItems = [];
$editing       = null;

function csrfField(): string {
    $token = htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verifyCsrfOrAbort(): void {
    $sent = (string)($_POST['csrf_token'] ?? '');
    $real = (string)($_SESSION['csrf_token'] ?? '');
    if ($sent === '' || $real === '' || !hash_equals($real, $sent)) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ hoặc đã hết hạn (CSRF). Vui lòng tải lại trang và thử lại.');
    }
}

function redirectTo(string $url): never {
    header('Location: ' . $url);
    exit;
}

function jsonResponse(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function formatDateVN(?string $iso): string {
    if (!$iso) return '';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($iso), $m)) {
        return "{$m[3]}/{$m[2]}/{$m[1]}";
    }
    return $iso;
}

function normalizeDateInput(string $raw): string {
    $raw = trim($raw);
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    return $raw;
}

function formatMoneyVN(int $amount): string {
    return number_format($amount, 0, ',', '.') . '₫';
}

function shiftMonth(string $ym, int $delta): string {
    $dt = DateTime::createFromFormat('Y-m-d', $ym . '-01');
    if (!$dt) return date('Y-m');
    $dt->modify(($delta >= 0 ? '+' : '') . $delta . ' month');
    return $dt->format('Y-m');
}

function formatMonthVN(string $ym): string {
    if (preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
        return "{$m[2]}/{$m[1]}";
    }
    return $ym;
}

function categoryMeta(string $name): array {
    $map = [
        'Ăn uống'       => ['icon' => '🍜', 'color' => '#F97316', 'bg' => '#FFF7ED'],
        'Đi lại'        => ['icon' => '🛵', 'color' => '#2563EB', 'bg' => '#EFF6FF'],
        'Học tập'       => ['icon' => '📚', 'color' => '#7C3AED', 'bg' => '#F5F3FF'],
        'Sinh hoạt'     => ['icon' => '🧴', 'color' => '#059669', 'bg' => '#ECFDF5'],
        'Tiền điện'     => ['icon' => '⚡', 'color' => '#CA8A04', 'bg' => '#FEFCE8'],
        'Tiền nước'     => ['icon' => '💧', 'color' => '#0891B2', 'bg' => '#ECFEFF'],
        'Tiền nhà'      => ['icon' => '🏠', 'color' => '#DB2777', 'bg' => '#FDF2F8'],
        'Y tế'          => ['icon' => '💊', 'color' => '#DC2626', 'bg' => '#FEF2F2'],
        'Phí liên lạc'  => ['icon' => '📱', 'color' => '#4F46E5', 'bg' => '#EEF2FF'],
        'Khác'          => ['icon' => '📦', 'color' => '#475569', 'bg' => '#F1F5F9'],
    ];
    return $map[$name] ?? ['icon' => '🏷️', 'color' => '#F97316', 'bg' => '#FFF7ED'];
}

// --- XỬ LÝ ACTION ---
if ($action === 'export_csv') {
    $month = $_GET['month'] ?? '';
    $catId = (int)($_GET['category_id'] ?? 0);
    $date  = normalizeDateInput((string)($_GET['date'] ?? ''));
    $year  = (string)($_GET['year'] ?? '');
    $kw    = (string)($_GET['q'] ?? '');
    $rows  = $expenseRepo->list(
        $month !== '' ? $month : null,
        $catId > 0 ? $catId : null,
        $date !== '' ? $date : null,
        $year !== '' ? $year : null,
        $kw !== '' ? $kw : null
    );
    $fname = 'so_chi_tieu_' . ($month !== '' ? $month : ($year !== '' ? $year : 'tat_ca')) . '.csv';
    CsvExporter::streamExpenses($rows, $fname);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfProtected = ['confirm_receipt', 'create_manual', 'update_expense', 'delete_expense', 'create_category'];
    if (in_array($action, $csrfProtected, true)) {
        verifyCsrfOrAbort();
    }
    if ($action === 'upload_ocr_ajax') {
        try {
            $maxMb = (int)Config::get('UPLOAD_MAX_SIZE_MB', '5');
            $meta  = FileValidator::validateAndStore($_FILES['receipt_image'] ?? [], $uploadDir, $maxMb);
            $uuid  = 'req-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
            $rid   = $receiptRepo->createUpload($uuid, $meta);

            $res = OcrClient::callOcr($uuid, $rid, $uploadDir . '/' . $meta['file_path'], $meta['mime_type']);
            if ($res['ok']) {
                $receiptRepo->markCompleted($rid, $res['data']);
                $fields = $res['data']['fields'] ?? [];
                jsonResponse([
                    'ok'               => true,
                    'receipt_id'       => $rid,
                    'ocr_status'       => 'completed',
                    'image_url'        => '/image.php?file=' . urlencode($meta['file_path']),
                    'fields'           => [
                        'store_name'       => $fields['store_name'] ?? '',
                        'purchase_date'    => $fields['purchase_date'] ?? '',
                        'purchase_date_vn' => formatDateVN($fields['purchase_date'] ?? ''),
                        'total_amount'     => $fields['total_amount'] ?? '',
                    ],
                    'missing_fields'   => $res['data']['missing_fields'] ?? [],
                    'items'            => $res['data']['items'] ?? [],
                    'category_summary' => $res['data']['category_summary'] ?? [],
                    'model_version'    => $res['data']['model_version'] ?? '',
                    'error_message'    => null,
                ]);
            } else {
                $receiptRepo->markFailed($rid, $res['error']);
                jsonResponse([
                    'ok'               => true,
                    'receipt_id'       => $rid,
                    'ocr_status'       => 'failed',
                    'image_url'        => '/image.php?file=' . urlencode($meta['file_path']),
                    'fields'           => ['store_name' => '', 'purchase_date' => '', 'purchase_date_vn' => '', 'total_amount' => ''],
                    'missing_fields'   => ['store_name', 'purchase_date', 'total_amount'],
                    'items'            => [],
                    'category_summary' => [],
                    'error_message'    => $res['error'],
                ]);
            }
        } catch (Throwable $e) {
            jsonResponse(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    if ($action === 'retry_ocr_ajax') {
        $rid = (int)($_POST['receipt_id'] ?? 0);
        $rec = $receiptRepo->findById($rid);
        if (!$rec) {
            jsonResponse(['ok' => false, 'message' => 'Không tìm thấy bản ghi hóa đơn để thử lại.'], 404);
        }
        $res = OcrClient::callOcr($rec['request_uuid'], (int)$rec['id'], $uploadDir . '/' . $rec['file_path'], $rec['mime_type']);
        if ($res['ok']) {
            $receiptRepo->markCompleted($rid, $res['data']);
            $fields = $res['data']['fields'] ?? [];
            jsonResponse([
                'ok'               => true,
                'receipt_id'       => $rid,
                'ocr_status'       => 'completed',
                'fields'           => [
                    'store_name'       => $fields['store_name'] ?? '',
                    'purchase_date'    => $fields['purchase_date'] ?? '',
                    'purchase_date_vn' => formatDateVN($fields['purchase_date'] ?? ''),
                    'total_amount'     => $fields['total_amount'] ?? '',
                ],
                'missing_fields'   => $res['data']['missing_fields'] ?? [],
                'items'            => $res['data']['items'] ?? [],
                'category_summary' => $res['data']['category_summary'] ?? [],
                    'model_version'    => $res['data']['model_version'] ?? '',
                'error_message'    => null,
            ]);
        } else {
            $receiptRepo->markFailed($rid, $res['error']);
            jsonResponse(['ok' => true, 'receipt_id' => $rid, 'ocr_status' => 'failed', 'error_message' => $res['error']]);
        }
    }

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
        $res = OcrClient::callOcr($rec['request_uuid'], (int)$rec['id'], $uploadDir . '/' . $rec['file_path'], $rec['mime_type']);
        if ($res['ok']) {
            $receiptRepo->markCompleted($rid, $res['data']);
            redirectTo('/?page=upload&receipt_id=' . $rid . '&ok=' . urlencode('Đã nhận dạng lại hóa đơn thành công.'));
        } else {
            $receiptRepo->markFailed($rid, $res['error']);
            redirectTo('/?page=upload&receipt_id=' . $rid);
        }
    }

    if ($action === 'confirm_receipt') {
        $payload = $_POST;
        $payload['purchase_date'] = normalizeDateInput((string)($payload['purchase_date'] ?? ''));
        $rid = (int)($payload['receipt_id'] ?? 0);
        $receipt = $receiptRepo->findById($rid);
        $check = ExpenseRepository::validatePayload($payload);
        $errors = $check['errors'];
        $formData = $payload;

        if (!$receipt) {
            $flashError = 'Vui lòng tải ảnh hóa đơn trước khi lưu.';
            $page = 'upload';
        } elseif (!empty($errors)) {
            $page = 'upload';
            $flashError = 'Vui lòng kiểm tra lại các trường bị báo lỗi bên dưới.';
        } else {
            try {
                $useSplit   = !empty($payload['save_split_categories']);
                $splitItems = json_decode((string)($payload['split_items_json'] ?? '[]'), true);

                if ($useSplit && is_array($splitItems) && count($splitItems) > 0) {
                    // Gom nhóm các món theo category_id
                    $grouped = [];
                    foreach ($splitItems as $it) {
                        $cid = (int)($it['category_id'] ?? 0);
                        $amt = (int)preg_replace('/\D+/', '', (string)($it['amount'] ?? '0'));
                        $nm  = trim((string)($it['name'] ?? ''));
                        if ($cid > 0 && $amt > 0 && $nm !== '') {
                            $grouped[$cid]['total'] = ($grouped[$cid]['total'] ?? 0) + $amt;
                            $grouped[$cid]['items'][] = $nm . ' (' . number_format($amt, 0, ',', '.') . 'đ)';
                        }
                    }

                    if (count($grouped) > 0) {
                        $splitSum = array_sum(array_map(fn($g) => (int)$g['total'], $grouped));
                        if ($splitSum !== (int)$check['clean']['total_amount']) {
                            throw new RuntimeException(
                                'Tổng các món (' . number_format($splitSum, 0, ',', '.') . '₫) chưa khớp với Tổng hóa đơn (' .
                                number_format((int)$check['clean']['total_amount'], 0, ',', '.') . '₫).'
                            );
                        }

                        $pdo->beginTransaction();
                        try {
                            $first = true;
                            $baseNote = trim((string)($check['clean']['note'] ?? ''));
                            foreach ($grouped as $cid => $grp) {
                                $itemText = implode(', ', $grp['items']);
                                $fullNote = $itemText . ($baseNote !== '' ? ' · ' . $baseNote : '');
                                if (!$first) {
                                    $fullNote .= ' [Hóa đơn #' . $rid . ']';
                                }
                                $expenseRepo->create([
                                    'store_name'    => $check['clean']['store_name'],
                                    'purchase_date' => $check['clean']['purchase_date'],
                                    'total_amount'  => $grp['total'],
                                    'category_id'   => $cid,
                                    'note'          => $fullNote,
                                ], $first ? $rid : null);
                                $first = false;
                            }
                            $pdo->commit();
                        } catch (Throwable $txErr) {
                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }
                            throw $txErr;
                        }
                        $m = substr($check['clean']['purchase_date'], 0, 7);
                        redirectTo('/?page=dashboard&month=' . urlencode($m) . '&ok=' . urlencode('Đã tách và lưu tự động vào ' . count($grouped) . ' mục chi tiêu!'));
                    }
                }

                // Mặc định: lưu 1 khoản chi duy nhất
                $expenseRepo->create($check['clean'], $rid);
                $m = substr($check['clean']['purchase_date'], 0, 7);
                redirectTo('/?page=dashboard&month=' . urlencode($m) . '&ok=' . urlencode('Đã xác nhận và lưu khoản chi vào sổ tháng ' . formatMonthVN($m) . '.'));
            } catch (Throwable $e) {
                $page = 'upload';
                $flashError = $e->getMessage();
            }
        }
    }

    if ($action === 'create_manual') {
        $payload = $_POST;
        $payload['purchase_date'] = normalizeDateInput((string)($payload['purchase_date'] ?? ''));
        $check = ExpenseRepository::validatePayload($payload);
        $errors = $check['errors'];
        $formData = $payload;
        if (!empty($errors)) {
            $page = 'manual';
            $flashError = 'Vui lòng kiểm tra lại các trường bị báo lỗi.';
        } else {
            $expenseRepo->create($check['clean'], null);
            $m = substr($check['clean']['purchase_date'], 0, 7);
            redirectTo('/?page=dashboard&month=' . urlencode($m) . '&ok=' . urlencode('Đã thêm khoản chi thành công.'));
        }
    }

    if ($action === 'update_expense') {
        $payload = $_POST;
        $payload['purchase_date'] = normalizeDateInput((string)($payload['purchase_date'] ?? ''));
        $id = (int)($payload['id'] ?? 0);
        $editing = $expenseRepo->findById($id);
        $check = ExpenseRepository::validatePayload($payload);
        $errors = $check['errors'];
        $formData = $payload;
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
$categories   = $categoryRepo->all();
$defaultMonth = date('Y-m');

if ($page === 'dashboard') {
    $month = $_GET['month'] ?? $defaultMonth;
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = $defaultMonth;
    $summary      = $expenseRepo->summaryByMonth($month);
    $trend6Months = $expenseRepo->trendByMonths($month, 6);
    $prevMonth    = shiftMonth($month, -1);
    $nextMonth    = shiftMonth($month, 1);
    $pageTitle    = 'Báo cáo tháng ' . formatMonthVN($month);
    $templateFile = $appDir . '/templates/dashboard.php';
} elseif ($page === 'calendar') {
    $month = $_GET['month'] ?? $defaultMonth;
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = $defaultMonth;
    $prevMonth     = shiftMonth($month, -1);
    $nextMonth     = shiftMonth($month, 1);
    $monthExpenses = $expenseRepo->list($month, null);
    $monthTotal    = array_sum(array_map(fn($r) => (int)$r['total_amount'], $monthExpenses));
    $dailyTotals   = [];
    $dailyItems    = [];
    foreach ($monthExpenses as $exp) {
        $d = $exp['purchase_date'];
        $dailyTotals[$d] = ($dailyTotals[$d] ?? 0) + (int)$exp['total_amount'];
        $meta = categoryMeta($exp['category_name']);
        $dailyItems[$d][] = [
            'id'            => (int)$exp['id'],
            'store_name'    => $exp['store_name'] ?: 'Không ghi cửa hàng',
            'category_name' => $exp['category_name'],
            'icon'          => $meta['icon'],
            'total_amount'  => (int)$exp['total_amount'],
            'note'          => $exp['note'] ?? '',
            'date_vn'       => formatDateVN($d),
        ];
    }
    $pageTitle    = 'Lịch chi tiêu ' . formatMonthVN($month);
    $templateFile = $appDir . '/templates/calendar.php';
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
            $detectedItems = $decoded['items'] ?? [];
        }
    }
    $pageTitle    = 'Quét hóa đơn tự động';
    $templateFile = $appDir . '/templates/upload.php';
} elseif ($page === 'manual') {
    if (empty($formData['purchase_date'])) $formData['purchase_date'] = date('Y-m-d');
    $pageTitle    = 'Nhập khoản chi';
    $templateFile = $appDir . '/templates/manual_expense.php';
} elseif ($page === 'edit_expense') {
    if ($editing === null) {
        $editing = $expenseRepo->findById((int)($_GET['id'] ?? 0));
        if (!$editing) redirectTo('/?page=expenses&err=' . urlencode('Không tìm thấy giao dịch.'));
        $formData = $editing;
    }
    $pageTitle    = 'Sửa giao dịch #' . (int)$editing['id'];
    $templateFile = $appDir . '/templates/manual_expense.php';
} elseif ($page === 'expenses') {
    $filterKeyword  = trim((string)($_GET['q'] ?? ''));
    $filterDateRaw  = trim((string)($_GET['date'] ?? ''));
    $filterDateIso  = normalizeDateInput($filterDateRaw);
    $filterYear     = trim((string)($_GET['year'] ?? ''));
    $filterMonth    = array_key_exists('month', $_GET) ? trim((string)$_GET['month']) : (($filterDateIso === '' && $filterYear === '') ? $defaultMonth : '');
    $filterCategory = (int)($_GET['category_id'] ?? 0);

    $expenses = $expenseRepo->list(
        $filterMonth !== '' ? $filterMonth : null,
        $filterCategory > 0 ? $filterCategory : null,
        $filterDateIso !== '' ? $filterDateIso : null,
        $filterYear !== '' ? $filterYear : null,
        $filterKeyword !== '' ? $filterKeyword : null
    );
    $filteredTotal = array_sum(array_map(fn($r) => (int)$r['total_amount'], $expenses));
    $pageTitle     = 'Tra cứu & Danh sách giao dịch';
    $templateFile  = $appDir . '/templates/expenses.php';
} elseif ($page === 'categories') {
    $pageTitle    = 'Quản lý nhóm chi';
    $templateFile = $appDir . '/templates/categories.php';
} else {
    redirectTo('/?page=dashboard');
}

require $appDir . '/templates/layout.php';
