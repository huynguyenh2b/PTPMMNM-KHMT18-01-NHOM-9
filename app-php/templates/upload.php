<?php
$selectedCat = (int)($formData['category_id'] ?? 1);
$isoDate     = $formData['purchase_date'] ?? '';
$hasReceipt  = !empty($receipt);
$imgSrc      = $hasReceipt ? '/image.php?file=' . urlencode($receipt['file_path']) : '';
$isFailed    = $hasReceipt && ($receipt['ocr_status'] ?? '') === 'failed';
?>
<div class="card">
  <div class="card-title">
    <span>📷 Quét hóa đơn & AI tự phân loại từng món <span id="ocrModelBadge" class="model-badge" style="display:none;"></span></span>
    <a href="/?page=manual" class="btn btn-outline btn-sm">✏️ Nhập thủ công</a>
  </div>

  <div id="ocrStatusBox" class="alert <?= $isFailed ? 'alert-err' : 'alert-info' ?>" style="<?= $hasReceipt ? '' : 'display:none;' ?>">
    <?php if ($isFailed): ?>
      ⚠️ OCR gặp lỗi: <?= htmlspecialchars($receipt['error_message'] ?? 'Không thể đọc ảnh') ?>. Bạn có thể bấm Thử quét lại hoặc nhập tay bên cạnh.
    <?php elseif ($hasReceipt): ?>
      ✅ Đã đọc xong hóa đơn. Kiểm tra danh sách món AI phân loại rồi bấm <strong>Xác nhận & Lưu</strong>.
    <?php endif; ?>
  </div>

  <div class="upload-grid">
    <div>
      <div id="ocrDropzone" class="dropzone" tabindex="0" role="button" aria-label="Chọn hoặc kéo thả ảnh hóa đơn để tự quét">
        <div id="scanOverlay" class="scan-overlay"></div>
        <img id="receiptPreview" class="preview-img" src="<?= htmlspecialchars($imgSrc) ?>" alt="Ảnh hóa đơn" style="<?= $hasReceipt ? '' : 'display:none;' ?>">
        <div id="dropPlaceholder" style="<?= $hasReceipt ? 'display:none;' : '' ?>">
          <div style="font-size:2.6rem;margin-bottom:8px;">📤</div>
          <div style="font-weight:700;font-size:1.05rem;">Chọn hoặc kéo thả ảnh hóa đơn vào đây</div>
          <div style="color:#64748b;font-size:0.86rem;margin-top:6px;">Tự động quét OCR & phân loại từng món (JPEG, PNG, WEBP · tối đa 5MB)</div>
        </div>
        <input id="receiptImageInput" type="file" name="receipt_image" accept="image/jpeg,image/png,image/webp" hidden>
      </div>

      <div style="display:flex;gap:10px;margin-top:12px;">
        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('receiptImageInput').click()">🖼️ Chọn ảnh khác</button>
        <button type="button" id="btnRetryOcrAjax" class="btn btn-outline btn-sm" style="<?= $isFailed ? '' : 'display:none;' ?>">🔄 Thử quét lại OCR</button>
      </div>
    </div>

    <form id="confirmReceiptForm" method="post" action="/?action=confirm_receipt">
      <?= csrfField() ?>
      <input type="hidden" id="receipt_id" name="receipt_id" value="<?= (int)($receipt['id'] ?? ($formData['receipt_id'] ?? 0)) ?>">
      <input type="hidden" id="split_items_json" name="split_items_json" value="[]">

      <div class="form-group">
        <label for="purchase_date_vn">Ngày mua (ngày/tháng/năm)</label>
        <div id="uploadDateStepper" class="date-stepper">
          <button type="button" class="icon-btn js-date-prev" aria-label="Ngày trước">‹</button>
          <input type="text" id="purchase_date_vn" class="input js-date-vn <?= (in_array('purchase_date', $missingFields, true) || isset($errors['purchase_date'])) ? 'field-warning' : '' ?>" placeholder="dd/mm/yyyy" maxlength="10" value="<?= htmlspecialchars(formatDateVN($isoDate)) ?>" required>
          <input type="hidden" name="purchase_date" class="js-date-iso" value="<?= htmlspecialchars($isoDate) ?>">
          <button type="button" class="icon-btn js-date-next" aria-label="Ngày sau">›</button>
        </div>
        <?php if (isset($errors['purchase_date'])): ?><div class="field-error"><?= htmlspecialchars($errors['purchase_date']) ?></div><?php endif; ?>
      </div>

      <div class="form-group">
        <label for="store_name">Tên cửa hàng</label>
        <input type="text" id="store_name" name="store_name" class="input <?= in_array('store_name', $missingFields, true) ? 'field-warning' : '' ?>" placeholder="Ví dụ: Circle K, Bách Hóa Xanh..." value="<?= htmlspecialchars((string)($formData['store_name'] ?? '')) ?>">
      </div>

      <div class="form-group">
        <label for="total_amount">Tổng hóa đơn (VNĐ)</label>
        <input type="text" inputmode="numeric" id="total_amount" name="total_amount" class="input <?= (in_array('total_amount', $missingFields, true) || isset($errors['total_amount'])) ? 'field-warning' : '' ?>" placeholder="0" value="<?= htmlspecialchars((string)($formData['total_amount'] ?? '')) ?>" required>
        <?php if (isset($errors['total_amount'])): ?><div class="field-error"><?= htmlspecialchars($errors['total_amount']) ?></div><?php endif; ?>
      </div>

      <!-- Khung AI tách món & phân loại tự động -->
      <div id="aiItemsSection" class="card" style="background:#fffaf5;border:1.5px solid #fed7aa;padding:14px;margin-bottom:14px;display:none;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
          <strong style="color:#c2410c;">🤖 AI đã nhận diện & phân loại các món</strong>
          <button type="button" id="btnAddAiItem" class="btn btn-outline btn-sm">+ Thêm món</button>
        </div>
        <div id="aiItemsList" style="display:flex;flex-direction:column;gap:8px;"></div>
        <div id="aiSummaryBadges" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;padding-top:10px;border-top:1px dashed #fdba74;"></div>
        <label style="display:flex;align-items:center;gap:8px;margin-top:10px;font-weight:600;font-size:0.88rem;color:#1e293b;cursor:pointer;">
          <input type="checkbox" id="saveSplitCategories" name="save_split_categories" value="1" checked>
          Tự động tách & lưu các món vào đúng từng mục chi tiêu tương ứng
        </label>
      </div>

      <div class="form-group">
        <label>Danh mục mặc định (dùng khi không tách món)</label>
        <input type="hidden" id="upload_category_id" name="category_id" value="<?= $selectedCat ?>">
        <div class="category-grid js-category-grid" data-target="upload_category_id">
          <?php foreach ($categories as $cat): $meta = categoryMeta($cat['name']); ?>
            <button type="button" class="category-tile <?= (int)$cat['id'] === $selectedCat ? 'active' : '' ?>" data-id="<?= (int)$cat['id'] ?>">
              <span class="cat-icon" style="background:<?= $meta['bg'] ?>;color:<?= $meta['color'] ?>;"><?= $meta['icon'] ?></span>
              <span class="cat-name"><?= htmlspecialchars($cat['name']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-group">
        <label for="note">Ghi chú thêm</label>
        <input type="text" id="note" name="note" class="input" placeholder="Thêm ghi chú (tùy chọn)" value="<?= htmlspecialchars((string)($formData['note'] ?? '')) ?>">
      </div>

      <button type="submit" id="btnSubmitReceipt" class="btn btn-primary btn-block">💾 Xác nhận & Lưu vào sổ chi tiêu</button>
    </form>
  </div>
</div>

<script type="application/json" id="categoriesCatalog"><?= json_encode(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']], $categories), JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="initialDetectedItems"><?= json_encode($detectedItems, JSON_UNESCAPED_UNICODE) ?></script>
