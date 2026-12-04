<?php use App\Core\Session; ?>
<section class="panel store-auth">
    <h1><?= $escape($title) ?></h1>
    <?php if ($error !== null): ?>
        <p class="notice" role="alert"><?= $escape($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= $escape($url($register ? 'register' : 'login')) ?>">
        <input type="hidden" name="csrf" value="<?= $escape(Session::token()) ?>">
        <?php if ($register): ?>
            <div class="field">
                <label for="name">Họ và tên</label>
                <input class="input" id="name" name="name" value="<?= $escape($name) ?>" autocomplete="name" minlength="2" maxlength="100" required>
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" name="email" type="email" value="<?= $escape($email) ?>" autocomplete="username" maxlength="254" required>
        </div>
        <div class="field">
            <label for="password">Mật khẩu</label>
            <input class="input" id="password" name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'aria-describedby="password-help"' : '' ?> required>
            <?php if ($register): ?>
                <small id="password-help">Mật khẩu phải từ 8 đến 72 byte.</small>
            <?php endif; ?>
        </div>
        <?php if ($register): ?>
            <div class="field">
                <label for="confirm">Nhập lại mật khẩu</label>
                <input class="input" id="confirm" name="confirm" type="password" autocomplete="new-password" required>
            </div>
        <?php endif; ?>
        <button class="btn full" type="submit"><?= $escape($title) ?></button>
    </form>
    <p class="store-auth-switch">
        <?= $register ? 'Đã có tài khoản?' : 'Chưa có tài khoản?' ?>
        <a class="text-link" href="<?= $escape($url($register ? 'login' : 'register')) ?>"><?= $register ? 'Đăng nhập' : 'Đăng ký' ?></a>
    </p>
</section>
