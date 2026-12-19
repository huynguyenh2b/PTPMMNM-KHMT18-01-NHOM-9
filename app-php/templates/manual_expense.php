<?php
$isEdit      = ($page === 'edit_expense' && $editing !== null);
$actionUrl   = $isEdit ? '/?action=update_expense' : '/?action=create_manual';
$selectedCat = (int)($formData['category_id'] ?? 1);
$isoDate     = $formData['purchase_date'] ?? date('Y-m-d');
?>
<div class="card" style="max-width:720px;margin:0 auto;">
  <div class="card-title">
    <span><?= $isEdit ? '✏️ Sửa khoản chi #' . (int)$editing['id'] : '✏️ Nhập khoản Tiền chi' ?></span>
    <a href="/?page=upload" class="btn btn-outline btn-sm">📷 Quét từ hóa đơn</a>
  </div>

  <?php if ($isEdit && !empty($editing['receipt_file'])): ?>
    <div style="margin-bottom:16px;text-align:center;">
      <img src="/image.php?file=<?= urlencode($editing['receipt_file']) ?>" alt="Ảnh hóa đơn đính kèm" style="max-height:260px;border-radius:12px;border:1px solid #e2e8f0;">
    </div>
  <?php endif; ?>

  <form method="post" action="<?= $actionUrl ?>
      <?= csrfField() ?>">
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
    <?php endif; ?>

    <div class="form-group">
      <label for="manual_date_vn">Ngày (ngày/tháng/năm)</label>
      <div class="date-stepper">
        <button type="button" class="icon-btn js-date-prev" aria-label="Ngày trước">‹</button>
        <input type="text" id="manual_date_vn" class="input js-date-vn <?= isset($errors['purchase_date']) ? 'field-warning' : '' ?>" placeholder="dd/mm/yyyy" maxlength="10" value="<?= htmlspecialchars(formatDateVN($isoDate)) ?>" required>
        <input type="hidden" name="purchase_date" class="js-date-iso" value="<?= htmlspecialchars($isoDate) ?>">
        <button type="button" class="icon-btn js-date-next" aria-label="Ngày sau">›</button>
      </div>
      <?php if (isset($errors['purchase_date'])): ?><div class="field-error"><?= htmlspecialchars($errors['purchase_date']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
      <label for="manual_store">Cửa hàng / Nơi chi</label>
      <input type="text" id="manual_store" name="store_name" class="input" placeholder="Ví dụ: Quán cơm, EVN, Nhà thuốc..." value="<?= htmlspecialchars((string)($formData['store_name'] ?? '')) ?>">
    </div>

    <div class="form-group">
      <label for="manual_amount">Tiền chi (VNĐ)</label>
      <input type="text" inputmode="numeric" id="manual_amount" name="total_amount" class="input <?= isset($errors['total_amount']) ? 'field-warning' : '' ?>" placeholder="0" value="<?= htmlspecialchars((string)($formData['total_amount'] ?? '')) ?>" required>
      <?php if (isset($errors['total_amount'])): ?><div class="field-error"><?= htmlspecialchars($errors['total_amount']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
      <label>Danh mục</label>
      <input type="hidden" id="manual_category_id" name="category_id" value="<?= $selectedCat ?>">
      <div class="category-grid js-category-grid" data-target="manual_category_id">
        <?php foreach ($categories as $cat): $meta = categoryMeta($cat['name']); ?>
          <button type="button" class="category-tile <?= (int)$cat['id'] === $selectedCat ? 'active' : '' ?>" data-id="<?= (int)$cat['id'] ?>">
            <span class="cat-icon" style="background:<?= $meta['bg'] ?>;color:<?= $meta['color'] ?>;"><?= $meta['icon'] ?></span>
            <span class="cat-name"><?= htmlspecialchars($cat['name']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="form-group">
      <label for="manual_note">Ghi chú</label>
      <input type="text" id="manual_note" name="note" class="input" placeholder="Thêm ghi chú" value="<?= htmlspecialchars((string)($formData['note'] ?? '')) ?>">
    </div>

    <button type="submit" class="btn btn-primary btn-block"><?= $isEdit ? '💾 Cập nhật khoản chi' : '➕ Nhập khoản Tiền chi' ?></button>
  </form>
</div>
