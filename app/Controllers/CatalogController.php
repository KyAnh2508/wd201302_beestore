<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ProductModel;

final class CatalogController extends Controller
{
    public function handle(string $route, string $base): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            http_response_code(405);
            echo 'Phương thức không được hỗ trợ.';
            return;
        }

        Session::start($base);
        $user = Session::user();
        $page = $route;
        $title = 'Sản phẩm';
        $model = new ProductModel();
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $data = [];

        if ($route === 'admin') {
            if ($user === null) {
                header('Location: ' . $base . '/login', true, 303);
                return;
            }
            $title = 'Quản trị';
            if ($user['vai_tro'] !== 'admin') {
                http_response_code(403);
                $page = 'message';
                $data['message'] = 'Tài khoản của bạn không có quyền quản trị.';
            } else {
                $data['products'] = $model->getAll(keyword: $query, visibleOnly: false);
            }
        } elseif ($route === 'product') {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $product = $id ? $model->findVisibleById($id) : null;
            if ($product === null) {
                http_response_code(404);
                $page = 'message';
                $data['message'] = 'Không tìm thấy sản phẩm.';
            } else {
                $title = $product['ten_san_pham'];
                $data['product'] = $product;
            }
        } else {
            $data['products'] = $model->getAll(keyword: $query);
        }
        $this->view('store/layout', compact('base', 'title', 'page', 'user', 'query') + $data);
    }
}
