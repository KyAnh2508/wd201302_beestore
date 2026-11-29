<nav class="admin-view-menu" aria-label="Menu quản trị">
    <?php foreach (['admin' => 'Sản phẩm', 'admin/categories' => 'Quản lý danh mục', 'admin/users' => 'Quản lý người dùng'] as $path => $label): ?>
        <a href="<?= $escape($url($path)) ?>"<?= $adminRoute === $path ? ' aria-current="page"' : '' ?>><?= $escape($label) ?></a>
    <?php endforeach; ?>
</nav>
