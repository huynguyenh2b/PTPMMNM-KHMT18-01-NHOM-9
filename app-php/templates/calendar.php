<?php
$firstDayTs   = strtotime($month . '-01');
$daysInMonth  = (int)date('t', $firstDayTs);
$startWeekday = (int)date('N', $firstDayTs); // 1 (Mon) .. 7 (Sun)
$todayIso     = date('Y-m-d');
?>
<div class="month-bar">
  <a class="icon-btn" href="/?page=calendar&month=<?= urlencode($prevMonth) ?>" aria-label="Tháng trước">‹</a>
  <div class="month-pill">📅 <?= htmlspecialchars(formatMonthVN($month)) ?></div>
  <a class="icon-btn" href="/?page=calendar&month=<?= urlencode($nextMonth) ?>" aria-label="Tháng sau">›</a>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px;">
    <div>
      <div style="font-size:0.85rem;color:#64748b;">Tổng chi tiêu tháng <?= htmlspecialchars(formatMonthVN($month)) ?></div>
      <div style="font-size:1.5rem;font-weight:800;color:#ef4444;">-<?= formatMoneyVN($monthTotal) ?></div>
    </div>
    <a href="/?page=upload" class="btn btn-primary btn-sm">📷 Quét hóa đơn mới</a>
  </div>

  <div class="calendar-weekdays">
    <div>Th 2</div><div>Th 3</div><div>Th 4</div><div>Th 5</div><div>Th 6</div><div style="color:#2563eb;">Th 7</div><div style="color:#ef4444;">CN</div>
  </div>

  <div class="calendar-grid">
    <?php for ($i = 1; $i < $startWeekday; $i++): ?>
      <div class="cal-cell empty"></div>
    <?php endfor; ?>

    <?php for ($day = 1; $day <= $daysInMonth; $day++):
      $dateIso = sprintf('%s-%02d', $month, $day);
      $spent   = $dailyTotals[$dateIso] ?? 0;
      $cls     = 'cal-cell' . ($dateIso === $todayIso ? ' today' : '');
    ?>
      <div class="<?= $cls ?>" data-date="<?= $dateIso ?>">
        <span class="cal-day"><?= $day ?></span>
        <?php if ($spent > 0): ?>
          <span class="cal-spend">-<?= number_format($spent, 0, ',', '.') ?></span>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>

<div class="card">
  <div id="calDetailTitle" class="card-title">Bấm vào một ngày trên lịch để xem chi tiết giao dịch</div>
  <div id="calDetailList">
    <p style="color:#64748b;margin:0;">Các ngày có khoản chi được hiển thị số tiền màu đỏ ngay trong ô lịch.</p>
  </div>
</div>

<script type="application/json" id="calendarData"><?= json_encode($dailyItems, JSON_UNESCAPED_UNICODE) ?></script>
