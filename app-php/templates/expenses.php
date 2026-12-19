<div class="card">
  <div class="card-title">
    <span>🔍 Tra cứu & Danh sách giao dịch</span>
    <a href="/?action=export_csv&month=<?= urlencode($filterMonth) ?>&category_id=<?= $filterCategory ?>&date=<?= urlencode($filterDateRaw) ?>&year=<?= urlencode($filterYear) ?>&q=<?= urlencode($filterKeyword) ?>" class="btn btn-outline btn-sm">⬇️ Xuất CSV kỳ này</a>
  </div>

  <form method="get" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:16px;align-items:end;">
    <input type="hidden" name="page" value="expenses">

    <div>
      <label style="display:block;font-size:0.8rem;color:#64748b;margin-bottom:4px;">Tìm món / cửa hàng</label>
      <input type="text" name="q" class="input" placeholder="Bánh mỳ, Lavie, Khẩu trang..." value="<?= htmlspecialchars($filterKeyword) ?>" style="padding:8px 12px;">
    </div>

    <div>
      <label style="display:block;font-size:0.8rem;color:#64748b;margin-bottom:4px;">Nhóm chi tiêu</label>
      <select name="category_id" class="input" style="padding:8px 12px;">
        <option value="0">Tất cả nhóm</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === $filterCategory ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label style="display:block;font-size:0.8rem;color:#64748b;margin-bottom:4px;">Theo ngày (dd/mm/yyyy)</label>
      <input type="text" name="date" class="input" placeholder="VD: 18/12/2026" value="<?= htmlspecialchars($filterDateRaw) ?>" style="padding:8px 12px;">
    </div>

    <div>
      <label style="display:block;font-size:0.8rem;color:#64748b;margin-bottom:4px;">Theo tháng</label>
      <input type="month" name="month" class="input" value="<?= htmlspecialchars($filterMonth) ?>" style="padding:8px 12px;">
    </div>

    <div>
      <label style="display:block;font-size:0.8rem;color:#64748b;margin-bottom:4px;">Theo năm</label>
      <input type="number" name="year" class="input" min="2020" max="2035" placeholder="VD: 2026" value="<?= htmlspecialchars($filterYear) ?>" style="padding:8px 12px;">
    </div>

    <div style="display:flex;gap:8px;">
      <button type="submit" class="btn btn-primary btn-sm" style="flex:1;">🔍 Tìm</button>
      <a href="/?page=expenses&month=" class="btn btn-outline btn-sm">Tất cả</a>
    </div>
  </form>

  <div class="alert alert-info" style="justify-content:space-between;">
    <span>Kết quả tìm thấy (<?= count($expenses) ?> giao dịch):</span>
    <strong style="font-size:1.1rem;"><?= formatMoneyVN($filteredTotal) ?></strong>
  </div>

  <?php if (empty($expenses)): ?>
    <p style="text-align:center;color:#64748b;padding:20px 0;">Không có giao dịch nào phù hợp với điều kiện tìm kiếm.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Ngày mua</th>
            <th>Cửa hàng / Các món đã mua</th>
            <th>Danh mục</th>
            <th>Số tiền</th>
            <th>Hóa đơn</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($expenses as $e): $meta = categoryMeta($e['category_name']); ?>
            <tr>
              <td style="font-weight:700;white-space:nowrap;"><?= htmlspecialchars(formatDateVN($e['purchase_date'])) ?></td>
              <td>
                <div style="font-weight:600;"><?= htmlspecialchars($e['store_name'] ?: '—') ?></div>
                <?php if (!empty($e['note'])): ?>
                  <div style="font-size:0.82rem;color:#64748b;"><?= htmlspecialchars($e['note']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;font-size:0.84rem;font-weight:600;background:<?= $meta['bg'] ?>;color:<?= $meta['color'] ?>;">
                  <?= $meta['icon'] ?> <?= htmlspecialchars($e['category_name']) ?>
                </span>
              </td>
              <td style="font-weight:800;color:#ef4444;white-space:nowrap;"><?= formatMoneyVN((int)$e['total_amount']) ?></td>
              <td>
                <?php if (!empty($e['receipt_file'])): ?>
                  <button type="button" class="btn btn-outline btn-sm js-view-receipt" data-src="/image.php?file=<?= urlencode($e['receipt_file']) ?>" data-title="<?= htmlspecialchars(($e['store_name'] ?: 'Hóa đơn') . ' · ' . formatDateVN($e['purchase_date'])) ?>">🖼️ Xem</button>
                <?php else: ?>
                  <span style="color:#94a3b8;">—</span>
                <?php endif; ?>
              </td>
              <td style="white-space:nowrap;">
                <a href="/?page=edit_expense&id=<?= (int)$e['id'] ?>" class="btn btn-outline btn-sm">Sửa</a>
                <form method="post" action="/?action=delete_expense" style="display:inline;" onsubmit="return confirm('Xóa giao dịch này?');">
      <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                  <input type="hidden" name="month" value="<?= htmlspecialchars($filterMonth) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const m = document.querySelector('input[name="month"]');
  const y = document.querySelector('input[name="year"]');
  const d = document.querySelector('input[name="date"]');
  y?.addEventListener('input', () => { if (y.value && m) m.value = ''; });
  d?.addEventListener('input', () => { if (d.value && m) m.value = ''; if (d.value && y) y.value = ''; });
});
</script>


<!-- Popup Modal xem nhanh ảnh hóa đơn -->
<div id="receiptModal" class="receipt-modal" hidden>
  <div class="receipt-modal-backdrop" id="receiptModalBackdrop"></div>
  <div class="receipt-modal-content" role="dialog" aria-modal="true" aria-labelledby="receiptModalTitle">
    <div class="receipt-modal-header">
      <strong id="receiptModalTitle">Ảnh hóa đơn</strong>
      <button type="button" id="receiptModalClose" class="btn btn-outline btn-sm" aria-label="Đóng">✕ Đóng</button>
    </div>
    <div class="receipt-modal-body">
      <img id="receiptModalImg" src="" alt="Ảnh hóa đơn phóng to">
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('receiptModal');
  const img = document.getElementById('receiptModalImg');
  const title = document.getElementById('receiptModalTitle');
  const closeBtn = document.getElementById('receiptModalClose');
  const backdrop = document.getElementById('receiptModalBackdrop');
  if (!modal || !img) return;

  const closeModal = () => { modal.hidden = true; img.src = ''; };
  document.querySelectorAll('.js-view-receipt').forEach((btn) => {
    btn.addEventListener('click', () => {
      img.src = btn.dataset.src || '';
      if (title) title.textContent = btn.dataset.title || 'Ảnh hóa đơn';
      modal.hidden = false;
    });
  });
  closeBtn?.addEventListener('click', closeModal);
  backdrop?.addEventListener('click', closeModal);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) closeModal(); });
});
</script>
