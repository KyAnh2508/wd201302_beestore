<section class="panel store-auth">
    <h1>Tài khoản</h1>
    <p>Xin chào, <strong><?= $escape($user['ho_ten']) ?></strong>.</p>
    <dl>
        <dt>Email</dt>
        <dd><?= $escape($user['email']) ?></dd>
    </dl>
    <a class="btn" href="<?= $escape($url('products')) ?>">Xem sản phẩm</a>
</section>
