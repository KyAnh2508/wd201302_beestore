<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminAccess;
use App\Core\Controller;
use App\Core\Session;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Services\ProductEditor;
use DomainException;
use PDOException;

final class ProductEditController extends Controller
{
    public function edit(string $base): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
            header('Allow: GET, HEAD, POST'); http_response_code(405); return;
        }
        $user = AdminAccess::user($base);
        if ($user === null) return;
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $product = $id ? (new ProductModel())->findById($id) : null;
        if ($product === null) { http_response_code(404); echo 'Không tìm thấy sản phẩm.'; return; }
        $error = null;
        if ($method === 'POST') {
            if (!Session::validToken($_POST['csrf'] ?? null)) { http_response_code(403); echo 'Biểu mẫu đã hết hạn.'; return; }
            $data = [];
            foreach (['ma_san_pham', 'ten_san_pham', 'gia_san_pham', 'id_danh_muc', 'mo_ta', 'trang_thai'] as $field) {
                $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
            }
            try {
                (new ProductEditor())->save($id, $data, $_FILES['image'] ?? null);
                header('Location: ' . $base . '/admin/products/edit?id=' . $id . '&saved=1', true, 303);
                return;
            } catch (DomainException $e) { $error = $e->getMessage(); }
            catch (PDOException $e) {
                if (!in_array((int) ($e->errorInfo[1] ?? 0), [1062, 1452], true)) throw $e;
                $error = 'Mã sản phẩm đã tồn tại hoặc danh mục không hợp lệ.';
            }
            $product = array_replace($product, $data);
            http_response_code(422);
        }
        $this->view('nguyen/layout', [
            'base' => $base, 'page' => 'product/edit', 'title' => 'Sửa sản phẩm', 'user' => $user,
            'product' => $product, 'categories' => (new CategoryModel())->getAll(false), 'error' => $error,
        ]);
    }
}
