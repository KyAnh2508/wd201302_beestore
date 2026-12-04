<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\UserModel;
use RuntimeException;

final class Session
{
    public static function start(string $base): void
    {
        if (!session_start([
            'use_strict_mode' => true,
            'use_only_cookies' => true,
            'cookie_path' => $base . '/',
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ])) {
            throw new RuntimeException('Cannot start session.');
        }
    }

    public static function user(): ?array
    {
        if (!isset($_SESSION['uid'])) {
            return null;
        }
        $user = UserModel::profile($_SESSION['uid']);
        if ($user === null || $user['trang_thai'] !== 'hoat_dong') {
            unset($_SESSION['uid']);
            return null;
        }
        return $user;
    }

    public static function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function validToken(mixed $token): bool
    {
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function setUser(?int $id): void
    {
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Cannot regenerate session ID.');
        }
        $_SESSION = $id === null ? [] : ['uid' => $id];
    }
}
