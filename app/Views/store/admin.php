<div class="page-heading">
    <h1>Quản trị</h1>
    <p>Danh sách sản phẩm</p>
</div>
<?php require __DIR__ . '/search.php'; ?>
<?php
$old = $_SESSION['old_product_input'] ?? [];
unset($_SESSION['old_product_input']);
$csrf = \App\Core\Session::token();
$oldStatus = (string) ($old['trang_thai'] ?? 'hien');
?>
<div class="panel">
    <form action="<?= $escape($url('admin/products/store')) ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">

        <label>Mã sản phẩm</label>
        <input type="text" name="ma_san_pham" maxlength="50" value="<?= $escape((string) ($old['ma_san_pham'] ?? '')) ?>" required>

        <label>Tên sản phẩm</label>
        <input type="text" name="ten_san_pham" maxlength="200" value="<?= $escape((string) ($old['ten_san_pham'] ?? '')) ?>" required>

        <label>Giá sản phẩm</label>
        <input type="number" name="gia_san_pham" step="0.01" min="0.01" max="9999999999.99" value="<?= $escape((string) ($old['gia_san_pham'] ?? '')) ?>" required>

        <label>Danh mục</label>
        <select name="id_danh_muc" required>
            <option value="">-- Chọn danh mục --</option>
            <?php foreach ($categories ?? [] as $cat): ?>
                <?php $catId = (int) ($cat['id_danh_muc'] ?? $cat['id'] ?? 0); ?>
                <option value="<?= $catId ?>" <?= ((string) ($old['id_danh_muc'] ?? '') === (string) $catId) ? 'selected' : '' ?>>
                    <?= $escape((string) ($cat['ten_danh_muc'] ?? $cat['name'] ?? '')) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Trạng thái</label>
        <select name="trang_thai">
            <option value="hien" <?= $oldStatus === 'hien' ? 'selected' : '' ?>>Hiển thị</option>
            <option value="an" <?= $oldStatus === 'an' ? 'selected' : '' ?>>Đã ẩn</option>
        </select>

        <label>Hình ảnh</label>
        <input type="file" name="hinh_anh" accept="image/jpeg,image/png,image/webp">

        <label>Mô tả</label>
        <textarea name="mo_ta"><?= $escape((string) ($old['mo_ta'] ?? '')) ?></textarea>

        <button type="submit">Thêm sản phẩm</button>
    </form>
</div>
<div class="panel table-wrap" tabindex="0" aria-label="Danh sách sản phẩm">
    <table>
        <thead>
            <tr>
                <th scope="col">Mã</th>
                <th scope="col">Tên sản phẩm</th>
                <th scope="col">Danh mục</th>
                <th scope="col">Giá</th>
                <th scope="col">Trạng thái sản phẩm</th>
                <th scope="col">Thao tác</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $item): ?>
            <tr>
                <td><?= $escape((string) ($item['ma_san_pham'] ?? '')) ?></td>
                <td><?= $escape((string) ($item['ten_san_pham'] ?? '')) ?></td>
                <td><?= $escape((string) ($item['ten_danh_muc'] ?? '')) ?></td>
                <td><?= $escape($price($item['gia_san_pham'] ?? 0)) ?></td>
                <td><?= (($item['trang_thai'] ?? '') === 'hien') ? 'Hiển thị' : 'Đã ẩn' ?></td>
                <td>
                    <form action="<?= $escape($url('admin/products/delete')) ?>" method="POST" onsubmit="return confirm('Xóa sản phẩm này?');" style="display:inline;">
                        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                        <input type="hidden" name="id_san_pham" value="<?= (int) ($item['id_san_pham'] ?? $item['id'] ?? 0) ?>">
                        <button type="submit">Xóa</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($products === []): ?>
            <tr><td colspan="6">Không tìm thấy sản phẩm phù hợp.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>