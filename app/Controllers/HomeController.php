<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ProductModel;
use App\Models\CategoryModel;

final class HomeController extends Controller
{
    public function index(string $base = ''): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            http_response_code(405);
            return;
        }
        Session::start($base);
        $this->view('nguyen/layout', [
            'base' => $base, 'title' => 'Bee Store — Mặc chất riêng', 'page' => 'home/index',
            'user' => Session::user(), 'products' => (new ProductModel())->getAll(),
            'categories' => (new CategoryModel())->getAll(),
        ]);
    }
}
