<?php $src = $image($product['hinh_anh']); ?>
<p class="breadcrumb"><a href="<?= $escape($url('')) ?>">Trang chủ</a> / <?= $escape($product['ten_danh_muc']) ?></p>
<article class="ng-detail">
    <div class="ng-photo"><?php if ($src !== null): ?><img src="<?= $escape($src) ?>" alt="<?= $escape($product['ten_san_pham']) ?>"><?php else: ?><span>Chưa có ảnh</span><?php endif; ?></div>
    <div><p class="eyebrow"><?= $escape($product['ten_danh_muc']) ?></p><h1><?= $escape($product['ten_san_pham']) ?></h1>
        <p class="muted">Mã sản phẩm: <?= $escape($product['ma_san_pham']) ?></p>
        <p class="ng-detail-price"><?= $escape($money($product['gia_san_pham'])) ?></p>
        <h2>Mô tả sản phẩm</h2><p class="ng-description"><?= $escape($product['mo_ta'] ?: 'Chưa có mô tả cho sản phẩm này.') ?></p>
        <?php if ($isAdmin): ?><a class="btn" href="<?= $escape($url('admin/products/edit?id=' . $product['id_san_pham'])) ?>">Sửa sản phẩm</a><?php endif; ?>
    </div>
</article>
