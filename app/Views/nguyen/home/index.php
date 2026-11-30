<section class="ng-hero">
    <div><p class="eyebrow">The campus collection</p><h1>Mặc đơn giản.<br><em>Chất riêng</em><br>không giới hạn.</h1>
        <p>Những thiết kế dễ mặc, dễ phối, dành cho mỗi ngày đến trường.</p><a class="btn" href="#products">Khám phá ngay ↗</a>
    </div>
    <img src="<?= $escape($url('assets/images/panner_1.png')) ?>" alt="Bộ sưu tập Bee Store" width="1536" height="1024">
</section>
<section class="ng-categories" aria-label="Danh mục sản phẩm">
    <?php foreach ($categories as $category): ?>
        <span class="chip"><?= $escape($category['ten_danh_muc']) ?>
            <?php if ($isAdmin): ?><a href="<?= $escape($url('admin/categories/edit?id=' . $category['id_danh_muc'])) ?>">Sửa</a><?php endif; ?>
        </span>
    <?php endforeach; ?>
</section>
<section id="products" class="section">
    <div class="section-top"><div><p class="eyebrow">Bee Store picks</p><h2>Mới nhất dành cho bạn.</h2></div></div>
    <?php if ($products === []): ?><p class="notice">Chưa có sản phẩm đang hiển thị. Hãy quay lại sau nhé.</p><?php endif; ?>
    <div class="product-grid">
        <?php foreach (array_slice($products, 0, 12) as $product): $src = $image($product['hinh_anh']); ?>
            <article class="ng-card">
                <a class="ng-photo" href="<?= $escape($url('product?id=' . $product['id_san_pham'])) ?>">
                    <?php if ($src !== null): ?><img src="<?= $escape($src) ?>" alt="<?= $escape($product['ten_san_pham']) ?>" loading="lazy"><?php else: ?><span>Chưa có ảnh</span><?php endif; ?>
                </a>
                <div class="product-meta"><p class="muted"><?= $escape($product['ten_danh_muc']) ?></p>
                    <h3><a href="<?= $escape($url('product?id=' . $product['id_san_pham'])) ?>"><?= $escape($product['ten_san_pham']) ?></a></h3>
                    <p class="price"><?= $escape($money($product['gia_san_pham'])) ?></p>
                    <?php if ($isAdmin): ?><a class="text-link" href="<?= $escape($url('admin/products/edit?id=' . $product['id_san_pham'])) ?>">Sửa sản phẩm ↗</a><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
