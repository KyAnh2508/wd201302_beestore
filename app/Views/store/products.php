<div class="page-heading"><h1>Sản phẩm</h1></div>
<?php require __DIR__ . '/search.php'; ?>
<?php if ($products === []): ?>
    <p class="panel">Không tìm thấy sản phẩm phù hợp.</p>
<?php else: ?>
    <div class="product-grid">
    <?php foreach ($products as $item): ?>
        <?php $src = $image($item['hinh_anh']); ?>
        <article class="store-card">
            <a href="<?= $escape($url('product?id=' . (int) $item['id_san_pham'])) ?>">
                <div class="store-photo">
                    <?php if ($src !== null): ?>
                        <img src="<?= $escape($src) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span>Chưa có ảnh</span>
                    <?php endif; ?>
                </div>
                <div class="product-meta">
                    <p class="muted"><?= $escape($item['ten_danh_muc']) ?></p>
                    <h2><?= $escape($item['ten_san_pham']) ?></h2>
                    <strong><?= $escape($price($item['gia_san_pham'])) ?></strong>
                </div>
            </a>
        </article>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
