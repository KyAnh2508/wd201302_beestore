<div class="page-heading">
    <h1>Quản trị</h1>
    <p>Danh sách sản phẩm</p>
</div>
<?php require __DIR__ . '/search.php'; ?>
<div class="panel table-wrap" tabindex="0" aria-label="Danh sách sản phẩm">
    <table>
        <thead><tr><th scope="col">Mã</th><th scope="col">Tên sản phẩm</th><th scope="col">Danh mục</th><th scope="col">Giá</th><th scope="col">Trạng thái sản phẩm</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($products as $item): ?>
            <tr>
                <td><?= $escape($item['ma_san_pham']) ?></td>
                <td><?= $escape($item['ten_san_pham']) ?></td>
                <td><?= $escape($item['ten_danh_muc']) ?></td>
                <td><?= $escape($price($item['gia_san_pham'])) ?></td>
                <td><?= $item['trang_thai'] === 'hien' ? 'Hiển thị' : 'Đã ẩn' ?></td>
                <td><a class="btn light" href="<?= $escape($url('admin/products/edit?id=' . $item['id_san_pham'])) ?>">Sửa</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($products === []): ?>
            <tr><td colspan="6">Không tìm thấy sản phẩm phù hợp.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
