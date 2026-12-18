<div class="card">
    <h2>Tra cứu & Quản lý giao dịch</h2>
    <form method="get" action="/" class="btn-row">
        <input type="hidden" name="page" value="expenses">
        <label for="f_month">Tháng:</label>
        <input id="f_month" type="month" name="month" value="<?= e($filterMonth) ?>" style="width:auto;">

        <label for="f_cat">Nhóm chi:</label>
        <select id="f_cat" name="category_id" style="width:auto;">
            <option value="">Tất cả nhóm</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= ($filterCategory === (int)$cat['id']) ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary">Lọc</button>
        <a class="btn btn-secondary" href="/?page=expenses">Bỏ lọc</a>
        <a class="btn btn-warn" href="/?action=export_csv&month=<?= e($filterMonth) ?>&category_id=<?= (int)$filterCategory ?>">
            Xuất CSV theo bộ lọc
        </a>
    </form>
</div>

<div class="card">
    <div class="summary-box" style="margin-bottom:10px;">
        <strong>Danh sách giao dịch (<?= count($expenses) ?> mục)</strong>
        <span>Tổng cộng đang hiển thị: <strong style="color:#0f4c5c;"><?= vnd($filteredTotal) ?></strong></span>
    </div>

    <?php if (empty($expenses)): ?>
        <div class="alert alert-info">Chưa có giao dịch nào khớp với bộ lọc hiện tại.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ngày mua</th>
                    <th>Cửa hàng</th>
                    <th>Nhóm chi</th>
                    <th class="text-right">Số tiền</th>
                    <th>Hóa đơn</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($expenses as $ex): ?>
                <tr>
                    <td><?= e($ex['purchase_date']) ?></td>
                    <td><?= e($ex['store_name'] ?? '(Nhập tay)') ?></td>
                    <td><?= e($ex['category_name']) ?></td>
                    <td class="text-right"><strong><?= vnd($ex['total_amount']) ?></strong></td>
                    <td>
                        <?php if (!empty($ex['receipt_file'])): ?>
                            <a href="/image.php?file=<?= e($ex['receipt_file']) ?>" target="_blank">Xem ảnh</a>
                        <?php else: ?>
                            <span class="muted">Không có</span>
                        <?php endif; ?>
                    </td>
                    <td class="btn-row">
                        <a class="btn btn-secondary" href="/?page=edit_expense&id=<?= (int)$ex['id'] ?>">Sửa</a>
                        <form method="post" action="/?action=delete_expense" onsubmit="return confirm('Xóa giao dịch này khỏi sổ chi tiêu?');">
                            <input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                            <input type="hidden" name="month" value="<?= e($filterMonth) ?>">
                            <button type="submit" class="btn btn-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
