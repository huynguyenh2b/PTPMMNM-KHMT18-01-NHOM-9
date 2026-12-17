<div class="card">
    <h2><?= !empty($editing) ? 'Chi tiết & Chỉnh sửa giao dịch #' . (int)$editing['id'] : 'Thêm khoản chi tiêu thủ công' ?></h2>

    <div class="<?= !empty($editing['receipt_file']) ? 'review-grid' : '' ?>">
        <?php if (!empty($editing['receipt_file'])): ?>
        <div class="receipt-preview">
            <h3>Ảnh hóa đơn đính kèm</h3>
            <img src="/image.php?file=<?= e($editing['receipt_file']) ?>" alt="Ảnh hóa đơn của giao dịch">
        </div>
        <?php endif; ?>

        <div>
            <form method="post" action="<?= !empty($editing) ? '/?action=update_expense' : '/?action=create_manual' ?>" novalidate>
                <?php if (!empty($editing)): ?>
                    <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="m_store">Tên cửa hàng / Nội dung</label>
                    <input id="m_store" type="text" name="store_name" value="<?= e($formData['store_name'] ?? '') ?>" placeholder="Ví dụ: Quán phở sáng">
                </div>

                <div class="form-group">
                    <label for="m_date">Ngày mua *</label>
                    <input id="m_date" type="date" name="purchase_date"
                           value="<?= e($formData['purchase_date'] ?? date('Y-m-d')) ?>"
                           class="<?= !empty($errors['purchase_date']) ? 'input-error' : '' ?>" required>
                    <?php if (!empty($errors['purchase_date'])): ?>
                        <div class="field-error"><?= e($errors['purchase_date']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="m_amount">Tổng tiền (VNĐ) *</label>
                    <input id="m_amount" type="text" inputmode="numeric" name="total_amount"
                           value="<?= e((string)($formData['total_amount'] ?? '')) ?>"
                           class="<?= !empty($errors['total_amount']) ? 'input-error' : '' ?>"
                           placeholder="Ví dụ: 35000" required>
                    <?php if (!empty($errors['total_amount'])): ?>
                        <div class="field-error"><?= e($errors['total_amount']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="m_cat">Nhóm chi tiêu *</label>
                    <select id="m_cat" name="category_id" class="<?= !empty($errors['category_id']) ? 'input-error' : '' ?>" required>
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
                    <label for="m_note">Ghi chú</label>
                    <input id="m_note" type="text" name="note" value="<?= e($formData['note'] ?? '') ?>">
                </div>

                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= !empty($editing) ? 'Lưu thay đổi' : 'Lưu khoản chi' ?></button>
                    <a href="/?page=expenses" class="btn btn-secondary">Quay lại danh sách</a>
                </div>
            </form>
        </div>
    </div>
</div>
