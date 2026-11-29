<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\UserModel;
use DomainException;
use PDOException;

final class AuthController extends Controller
{
    public function handle(string $route, string $base): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $allowed = match ($route) {
            'account' => ['GET', 'HEAD'],
            'logout' => ['POST'],
            default => ['GET', 'HEAD', 'POST'],
        };
        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            http_response_code(405);
            echo 'Phương thức không được hỗ trợ.';
            return;
        }

        Session::start($base);
        header('Cache-Control: no-store');
        $user = Session::user();
        $redirect = static function (string $target) use ($base): void {
            header('Location: ' . $base . '/' . $target, true, 303);
        };
        if ($method === 'POST' && !Session::validToken($_POST['csrf'] ?? null)) {
            http_response_code(403);
            echo 'Biểu mẫu đã hết hạn. Hãy tải lại trang.';
            return;
        }
        if ($route === 'logout') {
            Session::setUser(null);
            $redirect('login');
            return;
        }
        if ($route === 'account' && $user === null) {
            $redirect('login');
            return;
        }
        if ($route !== 'account' && $user !== null) {
            $redirect('account');
            return;
        }

        $read = static fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        $email = trim($read('email'));
        $name = $read('name');
        $register = $route === 'register';
        $error = null;
        if ($method === 'POST') {
            try {
                $password = $read('password');
                if (str_contains($password, "\0")) {
                    throw new DomainException('Mật khẩu chứa ký tự không hợp lệ.');
                }
                if ($register) {
                    if ($password !== $read('confirm')) {
                        throw new DomainException('Mật khẩu xác nhận chưa khớp.');
                    }
                    $id = UserModel::register($name, $email, $password);
                } else {
                    $account = strlen($password) <= 72 ? UserModel::verify($email, $password) : null;
                    if ($account === null) {
                        throw new DomainException('Email hoặc mật khẩu không đúng.');
                    }
                    $id = (int) $account['id_nguoi_dung'];
                }
                Session::setUser($id);
                $redirect('account');
                return;
            } catch (DomainException $exception) {
                $error = $exception->getMessage();
                http_response_code(422);
            } catch (PDOException $exception) {
                if (!$register || (int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                    throw $exception;
                }
                $error = 'Email đã được sử dụng.';
                http_response_code(409);
            }
        }

        $title = match ($route) {
            'account' => 'Tài khoản',
            'register' => 'Đăng ký',
            default => 'Đăng nhập',
        };
        $page = $route === 'account' ? 'account' : 'auth';
        $this->view('store/layout', compact('base', 'title', 'page', 'user', 'register', 'email', 'name', 'error'));
    }
}
