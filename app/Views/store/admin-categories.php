<div class="page-heading"><h1><?= $escape($title) ?></h1></div>
<?php require __DIR__ . '/search.php'; ?>
<p class="muted" id="category-edit-status">Form sửa danh mục chưa được tích hợp.</p>
<div class="panel table-wrap" tabindex="0" aria-label="Danh sách danh mục">
    <table>
        <thead><tr><th scope="col">Mã</th><th scope="col">Tên danh mục</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td><?= $escape((string) ($category['id_danh_muc'] ?? 0)) ?></td>
                <td><?= $escape((string) ($category['ten_danh_muc'] ?? '')) ?></td>
                <td><?= $escape((($category['trang_thai'] ?? '') === 'hien') ? 'Hiển thị' : 'Đã ẩn') ?></td>
                <td>
                    <button class="btn light" type="button" disabled aria-describedby="category-edit-status">Sửa</button>
                    <form action="<?= $escape($url('admin/categories/delete')) ?>" method="POST" onsubmit="return confirm('Xóa danh mục này?');" style="display:inline;">
                        <input type="hidden" name="csrf" value="<?= $escape(\App\Core\Session::token()) ?>">
                        <input type="hidden" name="id_danh_muc" value="<?= (int) ($category['id_danh_muc'] ?? 0) ?>">
                        <button type="submit">Xóa</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($categories === []): ?>
            <tr><td colspan="4">Không tìm thấy danh mục phù hợp.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>