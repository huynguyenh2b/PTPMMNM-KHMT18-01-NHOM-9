<div class="card">
    <form method="get" action="/" class="btn-row">
        <input type="hidden" name="page" value="dashboard">
        <label for="month-filter"><strong>Chọn tháng thống kê:</strong></label>
        <input id="month-filter" type="month" name="month" value="<?= e($summary['month']) ?>" style="width:auto;">
        <button type="submit" class="btn btn-primary">Xem tổng hợp</button>
        <a class="btn btn-secondary" href="/?action=export_csv&month=<?= e($summary['month']) ?>">Xuất CSV tháng này</a>
    </form>
</div>

<div class="card summary-box">
    <div>
        <div class="muted">Tổng chi tiêu đã xác nhận (Tháng <?= e($summary['month']) ?>)</div>
        <div class="big-number"><?= vnd($summary['total']) ?></div>
        <div class="muted"><?= (int)$summary['count'] ?> giao dịch đã lưu</div>
    </div>
    <div class="btn-row">
        <a class="btn btn-primary" href="/?page=upload">+ Tải ảnh hóa đơn</a>
        <a class="btn btn-secondary" href="/?page=expenses&month=<?= e($summary['month']) ?>">Xem tất cả giao dịch</a>
    </div>
</div>

<div class="card">
    <h2>Tổng chi theo từng nhóm (Tháng <?= e($summary['month']) ?>)</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nhóm chi tiêu</th>
                    <th class="text-right">Số giao dịch</th>
                    <th class="text-right">Tổng tiền</th>
                    <th>Chi tiết</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($summary['categories'] as $cat): ?>
                <tr>
                    <td><?= e($cat['name']) ?></td>
                    <td class="text-right"><?= (int)$cat['tx_count'] ?></td>
                    <td class="text-right"><strong><?= vnd($cat['total']) ?></strong></td>
                    <td>
                        <a href="/?page=expenses&month=<?= e($summary['month']) ?>&category_id=<?= (int)$cat['id'] ?>">
                            Mở các giao dịch →
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
