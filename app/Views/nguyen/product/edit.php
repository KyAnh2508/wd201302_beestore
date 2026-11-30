<?php use App\Core\Session; $src = $image($product['hinh_anh']); ?>
<section class="panel ng-form"><h1>Sửa sản phẩm</h1>
    <?php if ($error !== null): ?><p class="notice" role="alert"><?= $escape($error) ?></p><?php elseif (isset($_GET['saved'])): ?><p class="notice" role="status">Đã lưu sản phẩm.</p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= $escape($url('admin/products/edit?id=' . $product['id_san_pham'])) ?>">
        <input type="hidden" name="csrf" value="<?= $escape(Session::token()) ?>">
        <div class="form-grid">
            <div class="field"><label for="sku">Mã sản phẩm</label><input class="input" id="sku" name="ma_san_pham" maxlength="50" required value="<?= $escape($product['ma_san_pham']) ?>"></div>
            <div class="field"><label for="name">Tên sản phẩm</label><input class="input" id="name" name="ten_san_pham" maxlength="200" required value="<?= $escape($product['ten_san_pham']) ?>"></div>
            <div class="field"><label for="price">Giá sản phẩm (đ)</label><input class="input" id="price" name="gia_san_pham" type="number" min="0" max="9999999999.99" step="0.01" required value="<?= $escape($product['gia_san_pham']) ?>"></div>
            <div class="field"><label for="category">Danh mục</label><select id="category" name="id_danh_muc" required>
                <?php foreach ($categories as $category): ?><option value="<?= $escape($category['id_danh_muc']) ?>" <?= (string) $category['id_danh_muc'] === (string) $product['id_danh_muc'] ? 'selected' : '' ?>><?= $escape($category['ten_danh_muc']) ?><?= $category['trang_thai'] === 'an' ? ' (đang ẩn)' : '' ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <div class="field"><label for="description">Mô tả</label><textarea id="description" name="mo_ta" rows="5" maxlength="5000"><?= $escape($product['mo_ta']) ?></textarea></div>
        <div class="field"><label for="status">Trạng thái</label><select id="status" name="trang_thai"><option value="hien" <?= $product['trang_thai'] === 'hien' ? 'selected' : '' ?>>Hiển thị</option><option value="an" <?= $product['trang_thai'] === 'an' ? 'selected' : '' ?>>Ẩn</option></select></div>
        <?php if ($src !== null): ?><img class="ng-preview" src="<?= $escape($src) ?>" alt="Ảnh hiện tại"><?php endif; ?>
        <div class="field"><label for="image">Thay ảnh sản phẩm</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, WebP, tối đa 2 MB. Không chọn file để giữ ảnh hiện tại.</small></div>
        <div class="ng-actions"><button class="btn" type="submit">Lưu thay đổi</button><a href="<?= $escape($url('')) ?>">Về trang chủ</a></div>
    </form>
</section>
