<?php
$monthTotal = (int)($summary['total'] ?? 0);
$monthCount = (int)($summary['count'] ?? 0);
$catRows    = $summary['categories'] ?? [];
$trendRows  = $trend6Months ?? [];

$chartLabels = [];
$chartValues = [];
$chartColors = [];
foreach ($catRows as $c) {
    if ((int)$c['total'] > 0) {
        $meta = categoryMeta($c['name']);
        $chartLabels[] = $c['name'];
        $chartValues[] = (int)$c['total'];
        $chartColors[] = $meta['color'];
    }
}
?>

<div class="card">
  <div class="card-title" style="flex-wrap:wrap;gap:10px;">
    <div style="display:flex;align-items:center;gap:8px;">
      <a href="/?page=dashboard&month=<?= urlencode($prevMonth) ?>" class="btn btn-outline btn-sm" aria-label="Tháng trước">‹</a>
      <span style="font-size:1.15rem;font-weight:800;">📊 Báo cáo tháng <?= htmlspecialchars(formatMonthVN($month)) ?></span>
      <a href="/?page=dashboard&month=<?= urlencode($nextMonth) ?>" class="btn btn-outline btn-sm" aria-label="Tháng sau">›</a>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="/?page=upload" class="btn btn-primary btn-sm">📷 Quét hóa đơn</a>
      <a href="/?action=export_csv&month=<?= urlencode($month) ?>" class="btn btn-outline btn-sm">⬇️ Xuất CSV tháng này</a>
    </div>
  </div>

  <!-- Tổng chi tháng (bấm vào để xem toàn bộ giao dịch tháng này) -->
  <a href="/?page=expenses&month=<?= urlencode($month) ?>" class="summary-hero-link">
    <div>
      <div style="font-size:0.86rem;color:#64748b;font-weight:600;">Tổng chi tiêu đã xác nhận (<?= $monthCount ?> giao dịch)</div>
      <div style="font-size:2rem;font-weight:900;color:#ea580c;margin-top:4px;"><?= formatMoneyVN($monthTotal) ?></div>
    </div>
    <span class="btn btn-outline btn-sm">Xem chi tiết →</span>
  </a>

  <!-- 2 biểu đồ trực quan -->
  <div class="dashboard-charts-grid">
    <div class="chart-box">
      <div class="chart-title">Tỷ trọng theo nhóm (<?= htmlspecialchars(formatMonthVN($month)) ?>)</div>
      <?php if (empty($chartValues)): ?>
        <div class="chart-empty">Chưa có khoản chi nào trong tháng này.</div>
      <?php else: ?>
        <div class="chart-canvas-wrap">
          <canvas id="categoryDoughnutChart"></canvas>
        </div>
      <?php endif; ?>
    </div>

    <div class="chart-box">
      <div class="chart-title">Xu hướng chi tiêu 6 tháng gần nhất</div>
      <div class="chart-canvas-wrap">
        <canvas id="monthlyTrendChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- Danh sách tổng hợp theo nhóm (Click vào nhóm để lọc đúng danh sách giao dịch) -->
<div class="card">
  <div class="card-title">
    <span>🏷️ Chi tiết theo nhóm chi tiêu</span>
    <span style="font-size:0.82rem;color:#64748b;font-weight:500;">Nhấp vào từng nhóm để xem danh sách giao dịch</span>
  </div>

  <div style="display:flex;flex-direction:column;gap:8px;">
    <?php foreach ($catRows as $c):
      $cTotal = (int)$c['total'];
      $cCount = (int)$c['tx_count'];
      $pct    = $monthTotal > 0 ? round(($cTotal / $monthTotal) * 100, 1) : 0;
      $meta   = categoryMeta($c['name']);
    ?>
      <a href="/?page=expenses&month=<?= urlencode($month) ?>&category_id=<?= (int)$c['id'] ?>" class="cat-summary-link">
        <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">
          <span class="cat-icon" style="background:<?= $meta['bg'] ?>;color:<?= $meta['color'] ?>;width:38px;height:38px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">
            <?= $meta['icon'] ?>
          </span>
          <div style="flex:1;min-width:0;">
            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;">
              <strong style="color:#0f172a;"><?= htmlspecialchars($c['name']) ?></strong>
              <span style="font-weight:800;color:<?= $cTotal > 0 ? '#ef4444' : '#94a3b8' ?>;white-space:nowrap;">
                <?= formatMoneyVN($cTotal) ?>
              </span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;margin-top:6px;">
              <div style="flex:1;height:7px;background:#f1f5f9;border-radius:999px;overflow:hidden;">
                <div style="width:<?= $pct ?>%;height:100%;background:<?= $meta['color'] ?>;border-radius:999px;"></div>
              </div>
              <span style="font-size:0.78rem;color:#64748b;white-space:nowrap;">
                <?= $pct ?>% · <?= $cCount ?> GD
              </span>
            </div>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof Chart === 'undefined') return;

  const catLabels = <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>;
  const catValues = <?= json_encode($chartValues) ?>;
  const catColors = <?= json_encode($chartColors) ?>;

  const doughnutEl = document.getElementById('categoryDoughnutChart');
  if (doughnutEl && catValues.length > 0) {
    new Chart(doughnutEl, {
      type: 'doughnut',
      data: {
        labels: catLabels,
        datasets: [{
          data: catValues,
          backgroundColor: catColors,
          borderWidth: 2,
          borderColor: '#ffffff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '62%',
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 12 } } },
          tooltip: {
            callbacks: {
              label: (ctx) => ` ${ctx.label}: ${Number(ctx.raw).toLocaleString('vi-VN')}₫`
            }
          }
        }
      }
    });
  }

  const trendLabels = <?= json_encode(array_column($trendRows, 'label')) ?>;
  const trendValues = <?= json_encode(array_column($trendRows, 'total')) ?>;
  const trendEl = document.getElementById('monthlyTrendChart');
  if (trendEl) {
    new Chart(trendEl, {
      type: 'bar',
      data: {
        labels: trendLabels,
        datasets: [{
          label: 'Tổng chi (VNĐ)',
          data: trendValues,
          backgroundColor: trendValues.map((_, i) => i === trendValues.length - 1 ? '#ea580c' : '#fdba74'),
          borderRadius: 8,
          maxBarThickness: 38
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => ` ${Number(ctx.raw).toLocaleString('vi-VN')}₫`
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: (v) => v >= 1000000 ? (v / 1000000) + 'tr' : (v >= 1000 ? (v / 1000) + 'k' : v)
            }
          }
        }
      }
    });
  }
});
</script>
