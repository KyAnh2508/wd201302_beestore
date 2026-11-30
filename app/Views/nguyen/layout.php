<?php
use App\Core\Session;

$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$url = static fn (string $path): string => $base . '/' . ltrim($path, '/');
$money = static fn (mixed $value): string => number_format((float) $value, 0, ',', '.') . ' ₫';
$isAdmin = ($user['vai_tro'] ?? null) === 'admin';
$image = static function (?string $path) use ($url): ?string {
    if ($path === null || $path === '') return null;
    $path = ltrim($path, '/');
    if (preg_match('~\Auploads/products/[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $path)) return $url($path);
    if (preg_match('~\A(?:assets/images/products/)?([a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp|avif))\z~i', $path, $match)) {
        return $url('assets/images/products/' . $match[1]);
    }
    return null;
};
$allowedPages = ['home/index', 'product/detail', 'product/edit', 'category/edit', 'message'];
if (!in_array($page, $allowedPages, true)) throw new RuntimeException('Giao diện không hợp lệ.');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?> · Bee Store</title>
    <link rel="stylesheet" href="<?= $escape($url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= $escape($url('assets/css/store-pages.css')) ?>">
    <link rel="stylesheet" href="<?= $escape($url('assets/css/nguyen-pages.css')) ?>">
</head>
<body>
<header class="store-header"><div class="wrap store-nav">
    <a class="store-brand" href="<?= $escape($url('')) ?>">BEE<span>STORE</span></a>
    <nav aria-label="Điều hướng chính">
        <a href="<?= $escape($url('products')) ?>">Sản phẩm</a>
        <?php if ($isAdmin): ?><a href="<?= $escape($url('admin')) ?>">Quản trị</a><?php endif; ?>
        <?php if ($user !== null): ?>
            <a href="<?= $escape($url('account')) ?>">Tài khoản</a>
            <form method="post" action="<?= $escape($url('logout')) ?>">
                <input type="hidden" name="csrf" value="<?= $escape(Session::token()) ?>">
                <button class="btn light" type="submit">Đăng xuất</button>
            </form>
        <?php else: ?><a href="<?= $escape($url('login')) ?>">Đăng nhập</a><?php endif; ?>
    </nav>
</div></header>
<main class="wrap store-main"><?php require __DIR__ . '/' . $page . '.php'; ?></main>
</body>
</html>
