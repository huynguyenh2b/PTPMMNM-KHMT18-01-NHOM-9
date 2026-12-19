<div class="card" style="max-width:760px;margin:0 auto;">
  <div class="card-title">🏷️ Quản lý danh mục chi tiêu</div>

  <form method="post" action="/?action=create_category" style="display:flex;gap:10px;margin-bottom:20px;">
      <?= csrfField() ?>
    <input type="text" name="name" class="input" placeholder="Nhập tên danh mục mới (ví dụ: Quần áo, Mỹ phẩm...)" required>
    <button type="submit" class="btn btn-primary" style="white-space:nowrap;">➕ Thêm nhóm</button>
  </form>

  <div class="category-grid">
    <?php foreach ($categories as $cat): $meta = categoryMeta($cat['name']); ?>
      <div class="category-tile" style="cursor:default;">
        <span class="cat-icon" style="background:<?= $meta['bg'] ?>;color:<?= $meta['color'] ?>;"><?= $meta['icon'] ?></span>
        <span class="cat-name"><?= htmlspecialchars($cat['name']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
