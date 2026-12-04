<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\UserModel;

final class AdminController extends Controller
{
    public function handle(string $route, string $base): void
    {
        header('Cache-Control: no-store');
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            http_response_code(405);
            echo 'Phương thức không được hỗ trợ.';
            return;
        }

        Session::start($base);
        $user = Session::user();
        if ($user === null) {
            header('Location: ' . $base . '/login', true, 303);
            return;
        }
        if ($user['vai_tro'] !== 'admin') {
            http_response_code(403);
            $this->view('store/layout', [
                'base' => $base,
                'user' => $user,
                'title' => 'Quản trị',
                'page' => 'message',
                'message' => 'Tài khoản của bạn không có quyền quản trị.',
            ]);
            return;
        }

        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $adminRoute = $route;
        $data = match ($route) {
            'admin/categories' => [
                'title' => 'Quản lý danh mục',
                'page' => 'admin-categories',
                'searchLabel' => 'Tìm theo tên danh mục',
                'categories' => (new CategoryModel())->getAll(visibleOnly: false, keyword: $query),
            ],
            'admin/users' => [
                'title' => 'Quản lý người dùng',
                'page' => 'admin-users',
                'searchLabel' => 'Tìm theo họ tên hoặc email',
                'users' => UserModel::listForAdmin($query),
            ],
            default => [
                'title' => 'Quản trị',
                'page' => 'admin',
                'products' => (new ProductModel())->getAll(keyword: $query, visibleOnly: false),
            ],
        };
        $this->view('store/layout', compact('base', 'user', 'query', 'adminRoute') + $data);
    }
}
