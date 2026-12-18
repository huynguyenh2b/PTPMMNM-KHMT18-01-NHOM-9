<div class="card">
    <h2>Thêm nhóm chi tiêu mới</h2>
    <form method="post" action="/?action=create_category" class="btn-row">
        <label for="cat_name">Tên nhóm chi:</label>
        <input id="cat_name" type="text" name="name" placeholder="Ví dụ: Mua sắm, Y tế..." required style="max-width:300px;">
        <button type="submit" class="btn btn-primary">Thêm nhóm</button>
    </form>
</div>

<div class="card">
    <h2>Danh sách nhóm chi tiêu</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên nhóm</th>
                <th>Ngày tạo</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= (int)$cat['id'] ?></td>
                <td><strong><?= e($cat['name']) ?></strong></td>
                <td><?= e($cat['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
