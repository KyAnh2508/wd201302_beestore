<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AdminAccess;
use App\Core\Controller;
use App\Core\Session;
use App\Models\CategoryModel;
use DomainException;
use PDOException;

final class CategoryEditController extends Controller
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
        $model = new CategoryModel();
        $category = $id ? $model->findById($id) : null;
        if ($category === null) { http_response_code(404); echo 'Không tìm thấy danh mục.'; return; }
        $error = null;
        if ($method === 'POST') {
            if (!Session::validToken($_POST['csrf'] ?? null)) { http_response_code(403); echo 'Biểu mẫu đã hết hạn.'; return; }
            $data = [];
            foreach (['ten_danh_muc', 'mo_ta', 'trang_thai'] as $field) {
                $data[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
            }
            try {
                if (mb_strlen($data['mo_ta'], 'UTF-8') > 5000) throw new DomainException('Mô tả tối đa 5000 ký tự.');
                $model->update($id, $data);
                header('Location: ' . $base . '/admin/categories/edit?id=' . $id . '&saved=1', true, 303);
                return;
            } catch (DomainException $e) { $error = $e->getMessage(); }
            catch (PDOException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                $error = 'Tên danh mục đã tồn tại.';
            }
            $category = array_replace($category, $data);
            http_response_code(422);
        }
        $this->view('nguyen/layout', compact('base', 'user', 'category', 'error') + [
            'page' => 'category/edit', 'title' => 'Sửa danh mục',
        ]);
    }
}
