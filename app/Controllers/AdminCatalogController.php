<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class AdminCatalogController extends Controller
{
    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
    private const ALLOWED_EXTENSIONS = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    private function guardAdminAction(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method !== 'POST') {
            http_response_code(405);
            throw new InvalidArgumentException('Phương thức yêu cầu không hợp lệ (chỉ chấp nhận POST).');
        }

        $user = Session::user();
        if ($user === null || !$this->isAdminUser($user)) {
            http_response_code(403);
            throw new RuntimeException('Bạn không có quyền quản trị để thực hiện thao tác này.');
        }

        $token = $_POST['csrf'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Session::validToken($token)) {
            http_response_code(419);
            throw new InvalidArgumentException('Phiên làm việc hoặc mã CSRF không hợp lệ.');
        }
    }

    private function isAdminUser(array $user): bool
    {
        if (isset($user['trang_thai']) && $user['trang_thai'] !== 'hoat_dong') {
            return false;
        }

        $role = strtolower(trim((string) ($user['vai_tro'] ?? $user['role'] ?? $user['quyen'] ?? '')));
        return in_array($role, ['admin', 'quan_tri', 'quantri', '1'], true)
            || !empty($user['is_admin']);
    }

    private function baseUrl(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = rtrim(dirname($scriptName), '/');
        return ($dir === '' || $dir === '.') ? '' : $dir;
    }

    private function redirectRoute(string $route): void
    {
        $cleanRoute = ltrim($route, '/');
        header('Location: ' . $this->baseUrl() . '/index.php?route=' . $cleanRoute);
        exit;
    }

    private function productUploadDir(): string
    {
        return dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'products';
    }

    /**
     * Lưu file vào public/uploads/products và trả về đường dẫn 'uploads/products/<ten_file>'.
     */
    private function handleProductImageUpload(?array $file): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Tải file ảnh thất bại (mã lỗi: ' . $errorCode . ').');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $origName = (string) ($file['name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            throw new InvalidArgumentException('Dung lượng ảnh phải lớn hơn 0 và tối đa 5MB.');
        }

        if (!is_uploaded_file($tmpPath)) {
            throw new InvalidArgumentException('File tải lên không hợp lệ.');
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED_EXTENSIONS[$ext])) {
            throw new InvalidArgumentException('Chỉ chấp nhận file ảnh JPG, JPEG, PNG hoặc WEBP.');
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false || empty($imageInfo['mime'])) {
            throw new InvalidArgumentException('Tệp tải lên không phải là ảnh hợp lệ.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? finfo_file($finfo, $tmpPath) : $imageInfo['mime'];
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!in_array($detectedMime, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Định dạng MIME của ảnh không được phép.');
        }

        $uploadDir = $this->productUploadDir();
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh sản phẩm.');
        }

        $fileName = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            throw new RuntimeException('Không thể lưu file ảnh lên máy chủ.');
        }

        return 'uploads/products/' . $fileName;
    }

    /**
     * Chỉ xóa file ảnh sau khi bản ghi DB đã xóa thành công và không còn sản phẩm nào khác dùng ảnh này.
     */
    private function deleteProductImageIfUnused(?string $imagePath, ProductModel $productModel, ?int $excludeProductId = null): void
    {
        if ($imagePath === null || trim($imagePath) === '') {
            return;
        }

        if ($productModel->countProductsUsingImage($imagePath, $excludeProductId) > 0) {
            return;
        }

        $cleanName = basename(trim($imagePath));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            return;
        }

        $baseDir = realpath($this->productUploadDir());
        if ($baseDir === false) {
            return;
        }

        $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . $cleanName);
        if ($fullPath === false) {
            return;
        }

        $normalizedBase = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (str_starts_with($fullPath, $normalizedBase) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public function storeProduct(): void
    {
        $uploadedRelPath = null;
        $productModel = new ProductModel();

        try {
            $this->guardAdminAction();

            $imageFile = $_FILES['hinh_anh'] ?? $_FILES['image'] ?? null;
            $uploadedRelPath = $this->handleProductImageUpload($imageFile);

            $newId = $productModel->create([
                'ma_san_pham'  => $_POST['ma_san_pham'] ?? $_POST['sku'] ?? '',
                'ten_san_pham' => $_POST['ten_san_pham'] ?? $_POST['name'] ?? '',
                'gia_san_pham' => $_POST['gia_san_pham'] ?? $_POST['price'] ?? 0,
                'id_danh_muc'  => $_POST['id_danh_muc'] ?? $_POST['category_id'] ?? 0,
                'mo_ta'        => $_POST['mo_ta'] ?? $_POST['description'] ?? '',
                'hinh_anh'     => $uploadedRelPath,
            ]);

            unset($_SESSION['old_product_input']);
            $_SESSION['flash_success'] = "Thêm sản phẩm #{$newId} thành công.";
            $this->redirectRoute('admin/products');
        } catch (Throwable $e) {
            if ($uploadedRelPath !== null) {
                $this->deleteProductImageIfUnused($uploadedRelPath, $productModel);
            }

            $_SESSION['old_product_input'] = [
                'ma_san_pham'  => (string) ($_POST['ma_san_pham'] ?? $_POST['sku'] ?? ''),
                'ten_san_pham' => (string) ($_POST['ten_san_pham'] ?? $_POST['name'] ?? ''),
                'gia_san_pham' => (string) ($_POST['gia_san_pham'] ?? $_POST['price'] ?? ''),
                'id_danh_muc'  => (string) ($_POST['id_danh_muc'] ?? $_POST['category_id'] ?? ''),
                'mo_ta'        => (string) ($_POST['mo_ta'] ?? $_POST['description'] ?? ''),
            ];
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirectRoute('admin/products/create');
        }
    }

    public function deleteProduct(): void
    {
        try {
            $this->guardAdminAction();

            $rawId = $_POST['id'] ?? $_POST['id_san_pham'] ?? null;
            if (filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId <= 0) {
                throw new InvalidArgumentException('ID sản phẩm không hợp lệ.');
            }

            $productId = (int) $rawId;
            $productModel = new ProductModel();
            // Chỉ xóa file ảnh nếu deleteById() thành công (đã commit xóa bản ghi DB)
            $deletedProduct = $productModel->deleteById($productId);

            $imagePath = $deletedProduct['hinh_anh'] ?? $deletedProduct['image'] ?? null;
            $this->deleteProductImageIfUnused(
                is_string($imagePath) ? $imagePath : null,
                $productModel,
                $productId
            );

            $_SESSION['flash_success'] = 'Đã xóa sản phẩm thành công.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirectRoute('admin/products');
    }

    public function deleteCategory(): void
    {
        try {
            $this->guardAdminAction();

            $rawId = $_POST['id'] ?? $_POST['id_danh_muc'] ?? null;
            if (filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId <= 0) {
                throw new InvalidArgumentException('ID danh mục không hợp lệ.');
            }

            $categoryModel = new CategoryModel();
            $categoryModel->deleteById((int) $rawId);

            $_SESSION['flash_success'] = 'Đã xóa danh mục thành công.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirectRoute('admin/categories');
    }
}