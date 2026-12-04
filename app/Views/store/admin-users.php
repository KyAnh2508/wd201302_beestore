<div class="page-heading"><h1><?= $escape($title) ?></h1></div>
<?php require __DIR__ . '/search.php'; ?>
<div class="panel table-wrap" tabindex="0" aria-label="Danh sách người dùng">
    <table>
        <thead><tr><th scope="col">Mã</th><th scope="col">Họ tên</th><th scope="col">Email</th><th scope="col">Điện thoại</th><th scope="col">Vai trò</th><th scope="col">Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($users as $account): ?>
            <tr>
                <td><?= $escape((string) $account['id_nguoi_dung']) ?></td>
                <td><?= $escape($account['ho_ten']) ?></td>
                <td><?= $escape($account['email']) ?></td>
                <td><?= $escape($account['sdt'] ?? '—') ?></td>
                <td><?= $escape(match ($account['vai_tro']) {
                    'admin' => 'Quản trị viên',
                    'khach_hang' => 'Khách hàng',
                    default => $account['vai_tro'],
                }) ?></td>
                <td><?= $escape($account['trang_thai'] === 'hoat_dong' ? 'Hoạt động' : $account['trang_thai']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($users === []): ?>
            <tr><td colspan="6">Không tìm thấy người dùng phù hợp.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
