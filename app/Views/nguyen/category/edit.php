<?php use App\Core\Session; ?>
<section class="panel ng-form"><h1>Sửa danh mục</h1>
    <?php if ($error !== null): ?><p class="notice" role="alert"><?= $escape($error) ?></p><?php elseif (isset($_GET['saved'])): ?><p class="notice" role="status">Đã lưu danh mục.</p><?php endif; ?>
    <form method="post" action="<?= $escape($url('admin/categories/edit?id=' . $category['id_danh_muc'])) ?>">
        <input type="hidden" name="csrf" value="<?= $escape(Session::token()) ?>">
        <div class="field"><label for="name">Tên danh mục</label><input class="input" id="name" name="ten_danh_muc" maxlength="100" required value="<?= $escape($category['ten_danh_muc']) ?>"></div>
        <div class="field"><label for="description">Mô tả</label><textarea id="description" name="mo_ta" rows="5" maxlength="5000"><?= $escape($category['mo_ta']) ?></textarea></div>
        <div class="field"><label for="status">Trạng thái</label><select id="status" name="trang_thai"><option value="hien" <?= $category['trang_thai'] === 'hien' ? 'selected' : '' ?>>Hiển thị</option><option value="an" <?= $category['trang_thai'] === 'an' ? 'selected' : '' ?>>Ẩn</option></select></div>
        <div class="ng-actions"><button class="btn" type="submit">Lưu danh mục</button><a href="<?= $escape($url('')) ?>">Về trang chủ</a></div>
    </form>
</section>
