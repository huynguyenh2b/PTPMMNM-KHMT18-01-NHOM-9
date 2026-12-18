<div class="card">
    <h2>Tải ảnh hóa đơn để nhận dạng (OCR)</h2>
    <form id="ocr-upload-form" method="post" action="/?action=upload_ocr" enctype="multipart/form-data" class="btn-row">
        <label for="receipt_image">Chọn ảnh hóa đơn (JPG, PNG, WEBP, tối đa 5 MB):</label>
        <input id="receipt_image" type="file" name="receipt_image" accept="image/jpeg,image/png,image/webp" required style="width:auto;">
        <button id="ocr-submit-btn" type="submit" class="btn btn-primary">Tải lên & Đọc hóa đơn</button>
    </form>
    <div id="ocr-loading-status" class="alert alert-info hidden" style="margin-top:12px;" role="status">
        Đang gửi ảnh sang dịch vụ Python OCR, vui lòng chờ...
    </div>
</div>

<?php if (!empty($receipt)): ?>
<div class="card">
    <h2>Đối chiếu & Xác nhận khoản chi (Hóa đơn #<?= (int)$receipt['id'] ?>)</h2>
    <p class="muted">
        Khoản chi <strong>chưa được cộng vào sổ tháng</strong> cho đến khi bạn kiểm tra, sửa sai (nếu có) và nhấn <strong>Xác nhận & Lưu vào sổ</strong>.
    </p>

    <?php if ($receipt['ocr_status'] === 'failed'): ?>
        <div class="alert alert-warn" role="alert">
            <strong>Dịch vụ OCR gặp lỗi hoặc quá thời gian chờ:</strong> <?= e($receipt['error_message']) ?><br>
            Ảnh hóa đơn của bạn vẫn được giữ nguyên bên dưới. Bạn có thể bấm <strong>Thử nhận dạng lại</strong> hoặc tự điền 3 trường rồi lưu ngay.
        </div>
        <form method="post" action="/?action=retry_ocr" style="margin-bottom:14px;">
            <input type="hidden" name="receipt_id" value="<?= (int)$receipt['id'] ?>">
            <button type="submit" class="btn btn-warn">Thử nhận dạng lại (Retry OCR)</button>
        </form>
    <?php elseif (!empty($missingFields)): ?>
        <div class="alert alert-warn" role="status">
            Hệ thống chưa đọc được một số trường (<?= e(implode(', ', $missingFields)) ?>). Vui lòng kiểm tra ảnh bên cạnh và điền bổ sung.
        </div>
    <?php endif; ?>

    <div class="review-grid">
        <div class="receipt-preview">
            <h3>Ảnh hóa đơn gốc</h3>
            <img src="/image.php?file=<?= e($receipt['file_path']) ?>" alt="Ảnh hóa đơn tải lên">
            <p class="muted">Tệp: <?= e($receipt['original_filename']) ?> | Model: <?= e($receipt['model_version'] ?? 'chưa có') ?></p>
        </div>

        <div>
            <h3>Thông tin trích xuất (chỉnh sửa trước khi lưu)</h3>
            <form method="post" action="/?action=confirm_receipt" novalidate>
                <input type="hidden" name="receipt_id" value="<?= (int)$receipt['id'] ?>">

                <?php
                $storeMissing = in_array('store_name', $missingFields ?? [], true);
                $dateMissing  = in_array('purchase_date', $missingFields ?? [], true);
                $amtMissing   = in_array('total_amount', $missingFields ?? [], true);
                ?>

                <div class="form-group">
                    <label for="store_name">Tên cửa hàng</label>
                    <input id="store_name" type="text" name="store_name"
                           value="<?= e($formData['store_name'] ?? '') ?>"
                           class="<?= !empty($errors['store_name']) ? 'input-error' : ($storeMissing ? 'input-warn' : '') ?>"
                           placeholder="Ví dụ: Cửa hàng Tiện lợi ABC">
                    <?php if (!empty($errors['store_name'])): ?>
                        <div class="field-error"><?= e($errors['store_name']) ?></div>
                    <?php elseif ($storeMissing): ?>
                        <div class="field-warn">OCR chưa đọc được tên cửa hàng, bạn có thể nhập bổ sung.</div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="purchase_date">Ngày mua (YYYY-MM-DD) *</label>
                    <input id="purchase_date" type="date" name="purchase_date"
                           value="<?= e($formData['purchase_date'] ?? '') ?>"
                           class="<?= !empty($errors['purchase_date']) ? 'input-error' : ($dateMissing ? 'input-warn' : '') ?>" required>
                    <?php if (!empty($errors['purchase_date'])): ?>
                        <div class="field-error"><?= e($errors['purchase_date']) ?></div>
                    <?php elseif ($dateMissing): ?>
                        <div class="field-warn">OCR chưa đọc được ngày mua, vui lòng chọn ngày từ hóa đơn.</div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="total_amount">Tổng tiền (VNĐ) *</label>
                    <input id="total_amount" type="text" inputmode="numeric" name="total_amount"
                           value="<?= e((string)($formData['total_amount'] ?? '')) ?>"
                           class="<?= !empty($errors['total_amount']) ? 'input-error' : ($amtMissing ? 'input-warn' : '') ?>"
                           placeholder="Ví dụ: 58000" required>
                    <?php if (!empty($errors['total_amount'])): ?>
                        <div class="field-error"><?= e($errors['total_amount']) ?></div>
                    <?php elseif ($amtMissing): ?>
                        <div class="field-warn">OCR chưa đọc được tổng tiền, vui lòng nhập số tiền chính xác.</div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="category_id">Nhóm chi tiêu *</label>
                    <select id="category_id" name="category_id" class="<?= !empty($errors['category_id']) ? 'input-error' : '' ?>" required>
                        <option value="">-- Chọn nhóm chi --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= ((int)($formData['category_id'] ?? 1) === (int)$cat['id']) ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['category_id'])): ?>
                        <div class="field-error"><?= e($errors['category_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="note">Ghi chú</label>
                    <input id="note" type="text" name="note" value="<?= e($formData['note'] ?? '') ?>" placeholder="Tùy chọn">
                </div>

                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">Xác nhận & Lưu vào sổ</button>
                    <a href="/?page=upload" class="btn btn-secondary">Tải ảnh khác</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
