<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ProductModel;

final class ProductDetailController extends Controller
{
    public function show(string $base): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            http_response_code(405);
            return;
        }
        Session::start($base);
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $product = $id ? (new ProductModel())->findVisibleById($id) : null;
        if ($product === null) http_response_code(404);
        $this->view('nguyen/layout', [
            'base' => $base, 'page' => $product === null ? 'message' : 'product/detail',
            'title' => $product['ten_san_pham'] ?? 'Không tìm thấy sản phẩm',
            'message' => 'Sản phẩm không tồn tại hoặc đang bị ẩn.',
            'product' => $product, 'user' => Session::user(),
        ]);
    }
}
