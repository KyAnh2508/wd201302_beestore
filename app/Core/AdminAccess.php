<?php
declare(strict_types=1);

namespace App\Core;

final class AdminAccess
{
    public static function user(string $base): ?array
    {
        header('Cache-Control: no-store');
        Session::start($base);
        $user = Session::user();
        if ($user === null) {
            header('Location: ' . $base . '/login', true, 303);
            return null;
        }
        if (($user['vai_tro'] ?? null) !== 'admin') {
            http_response_code(403);
            echo 'Tài khoản của bạn không có quyền quản trị.';
            return null;
        }
        return $user;
    }
}
