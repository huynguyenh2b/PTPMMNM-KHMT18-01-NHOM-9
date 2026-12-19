<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?> · Sổ chi tiêu OCR</title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="/?page=dashboard">
        <span class="brand-badge">🧾</span>
        <span>Sổ Chi Tiêu OCR</span>
      </a>
      <nav class="nav-desktop">
        <a class="nav-link <?= $page === 'upload' ? 'active' : '' ?>" href="/?page=upload">📷 Quét hóa đơn</a>
        <a class="nav-link <?= $page === 'manual' ? 'active' : '' ?>" href="/?page=manual">✏️ Nhập tay</a>
        <a class="nav-link <?= $page === 'calendar' ? 'active' : '' ?>" href="/?page=calendar">📅 Lịch</a>
        <a class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>" href="/?page=dashboard">📊 Báo cáo</a>
        <a class="nav-link <?= $page === 'expenses' ? 'active' : '' ?>" href="/?page=expenses">📋 Giao dịch</a>
        <a class="nav-link <?= $page === 'categories' ? 'active' : '' ?>" href="/?page=categories">🏷️ Nhóm chi</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <?php if ($flashSuccess !== ''): ?>
      <div class="alert alert-ok">✅ <?= htmlspecialchars($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
      <div class="alert alert-err">⚠️ <?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

    <?php require $templateFile; ?>
  </main>

  <nav class="nav-mobile">
    <a class="<?= $page === 'upload' ? 'active' : '' ?>" href="/?page=upload"><span class="m-icon">📷</span>Quét ảnh</a>
    <a class="<?= $page === 'manual' ? 'active' : '' ?>" href="/?page=manual"><span class="m-icon">✏️</span>Nhập vào</a>
    <a class="<?= $page === 'calendar' ? 'active' : '' ?>" href="/?page=calendar"><span class="m-icon">📅</span>Lịch</a>
    <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="/?page=dashboard"><span class="m-icon">📊</span>Báo cáo</a>
    <a class="<?= $page === 'expenses' ? 'active' : '' ?>" href="/?page=expenses"><span class="m-icon">📋</span>Sổ chi</a>
  </nav>

  <script src="/js/app.js"></script>
</body>
</html>
