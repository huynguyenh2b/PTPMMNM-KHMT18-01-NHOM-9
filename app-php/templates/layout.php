<?php
declare(strict_types=1);
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function vnd(int|float|string $n): string { return number_format((float)$n, 0, ',', '.') . ' đ'; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Sổ chi tiêu đọc hóa đơn từ ảnh') ?> - Nhóm 9</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header>
    <div class="container nav-wrap">
        <h1>Sổ chi tiêu OCR (FIT4111 - Đề tài 03)</h1>
        <nav aria-label="Điều hướng chính">
            <a href="/?page=dashboard" class="<?= ($page === 'dashboard') ? 'active' : '' ?>">Tổng hợp tháng</a>
            <a href="/?page=upload" class="<?= ($page === 'upload') ? 'active' : '' ?>">Đọc hóa đơn</a>
            <a href="/?page=manual" class="<?= ($page === 'manual') ? 'active' : '' ?>">Nhập thủ công</a>
            <a href="/?page=expenses" class="<?= ($page === 'expenses' || $page === 'edit_expense') ? 'active' : '' ?>">Giao dịch & CSV</a>
            <a href="/?page=categories" class="<?= ($page === 'categories') ? 'active' : '' ?>">Nhóm chi</a>
        </nav>
    </div>
</header>
<main class="container">
    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="status"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
        <div class="alert alert-error" role="alert"><?= e($flashError) ?></div>
    <?php endif; ?>

    <?php require $templateFile; ?>
</main>
<script src="/js/app.js"></script>
</body>
</html>
