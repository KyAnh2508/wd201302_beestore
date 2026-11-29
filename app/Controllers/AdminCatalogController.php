<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class AdminCatalogController extends Controller
{
    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5MB
    private const ALLOWED_EXTENSIONS = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    private function uploadDir(): string
    {
        // Chỉnh lại đường dẫn nếu thư mục public của nhóm nằm ở vị trí khác
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
    }

    /**
     * Lưu file ảnh tải lên an toàn và trả về tên file (ví dụ: prod_6749a...jpg).
     */
    private function handleProductImageUpload(?array $file, bool $required = false): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new InvalidArgumentException('Vui lòng chọn ảnh sản phẩm.');
            }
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

        $uploadDir = $this->uploadDir();
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh sản phẩm.');
        }

        $fileName = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            throw new RuntimeException('Không thể lưu file ảnh lên máy chủ.');
        }

        return $fileName;
    }

    /**
     * Xóa file ảnh của sản phẩm khỏi thư mục upload nếu tồn tại và nằm đúng trong thư mục đích.
     */
    private function deleteProductImageFile(?string $fileName): void
    {
        if ($fileName === null) {
            return;
        }

        $cleanName = basename(trim($fileName));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            return;
        }

        $baseDir = realpath($this->uploadDir());
        if ($baseDir === false) {
            return;
        }

        $fullPath = realpath($baseDir . DIRECTORY_SEPARATOR . $cleanName);
        if ($fullPath === false) {
            return;
        }

        // Đảm bảo file nằm gọn bên trong thư mục uploads/products
        $normalizedBase = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (str_starts_with($fullPath, $normalizedBase) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    /**
     * Tính năng 1: Thêm Product (kèm xử lý file ảnh).
     */
    public function storeProduct(): void
    {
        $uploadedFileName = null;

        try {
            $imageFile = $_FILES['hinh_anh'] ?? $_FILES['image'] ?? null;
            $uploadedFileName = $this->handleProductImageUpload($imageFile, required: false);

            $productModel = new ProductModel();
            $newId = $productModel->create([
                'ten_san_pham' => $_POST['ten_san_pham'] ?? $_POST['name'] ?? '',
                'gia_san_pham' => $_POST['gia_san_pham'] ?? $_POST['price'] ?? 0,
                'id_danh_muc'  => $_POST['id_danh_muc'] ?? $_POST['category_id'] ?? 0,
                'so_luong'     => $_POST['so_luong'] ?? $_POST['quantity'] ?? 0,
                'mo_ta'        => $_POST['mo_ta'] ?? $_POST['description'] ?? '',
                'hinh_anh'     => $uploadedFileName,
            ]);

            $_SESSION['flash_success'] = "Thêm sản phẩm #{$newId} thành công.";
            header('Location: index.php?controller=product&action=index');
            exit;
        } catch (Throwable $e) {
            // Nếu lưu DB lỗi mà ảnh đã upload lên thì xóa file rác để tránh mồ côi
            $this->deleteProductImageFile($uploadedFileName);

            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?controller=product&action=create');
            exit;
        }
    }

    /**
     * Tính năng 2: Xóa Product (xóa bản ghi DB + xóa file ảnh).
     */
    public function deleteProduct(): void
    {
        try {
            $rawId = $_POST['id'] ?? $_POST['id_san_pham'] ?? $_GET['id'] ?? null;
            if (filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId <= 0) {
                throw new InvalidArgumentException('ID sản phẩm không hợp lệ.');
            }

            $productModel = new ProductModel();
            $deletedProduct = $productModel->deleteById((int) $rawId);

            $imageName = $deletedProduct['hinh_anh'] ?? $deletedProduct['image'] ?? null;
            $this->deleteProductImageFile(is_string($imageName) ? $imageName : null);

            $_SESSION['flash_success'] = 'Đã xóa sản phẩm và tệp ảnh liên quan.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: index.php?controller=product&action=index');
        exit;
    }

    /**
     * Tính năng 3: Xóa Category.
     */
    public function deleteCategory(): void
    {
        try {
            $rawId = $_POST['id'] ?? $_POST['id_danh_muc'] ?? $_GET['id'] ?? null;
            if (filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId <= 0) {
                throw new InvalidArgumentException('ID danh mục không hợp lệ.');
            }

            $categoryModel = new CategoryModel();
            $categoryModel->deleteById((int) $rawId);

            $_SESSION['flash_success'] = 'Đã xóa danh mục thành công.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: index.php?controller=category&action=index');
        exit;
    }
}