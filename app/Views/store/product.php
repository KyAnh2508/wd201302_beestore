<?php $src = $image($product['hinh_anh']); ?>
<p><a class="text-link" href="<?= $escape($url('products')) ?>">← Sản phẩm</a></p>
<article class="store-detail">
    <div class="store-photo">
        <?php if ($src !== null): ?>
            <img src="<?= $escape($src) ?>" alt="<?= $escape($product['ten_san_pham']) ?>">
        <?php else: ?>
            <span>Chưa có ảnh</span>
        <?php endif; ?>
    </div>
    <div>
        <p class="muted"><?= $escape($product['ten_danh_muc']) ?></p>
        <h1><?= $escape($title) ?></h1>
        <p><strong><?= $escape($price($product['gia_san_pham'])) ?></strong></p>
        <p>Mã sản phẩm: <?= $escape($product['ma_san_pham']) ?></p>
        <?php if (!empty($product['mo_ta'])): ?>
            <p class="store-description"><?= $escape($product['mo_ta']) ?></p>
        <?php endif; ?>
    </div>
</article>
