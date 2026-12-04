<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use RuntimeException;

final class ProductImageStorage
{
    public function store(?array $file): ?string
    {
        if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])) {
            throw new DomainException('Không tải được ảnh. Hãy chọn lại file.');
        }
        $size = filesize($file['tmp_name']);
        if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
            throw new DomainException('Ảnh phải có dung lượng tối đa 2 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $dimensions = @getimagesize($file['tmp_name']);
        if (!isset($extensions[$mime]) || $dimensions === false || $dimensions[0] > 8000 || $dimensions[1] > 8000) {
            throw new DomainException('Chỉ nhận ảnh JPG, PNG hoặc WebP hợp lệ, tối đa 8000 × 8000 pixel.');
        }
        $directory = BASE_PATH . '/public/uploads/products';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục ảnh.');
        }
        $relative = 'uploads/products/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'], BASE_PATH . '/public/' . $relative)) {
            throw new RuntimeException('Không thể lưu ảnh.');
        }
        return $relative;
    }

    /** Chỉ xóa ảnh upload do ứng dụng sinh; không xóa ảnh mẫu hoặc đường dẫn ngoài thư mục. */
    public function deleteOwned(?string $path): void
    {
        if ($path === null || !preg_match('~\Auploads/products/[a-f0-9]{32}\.(jpg|png|webp)\z~D', $path)) return;
        $root = realpath(BASE_PATH . '/public/uploads/products');
        $file = realpath(BASE_PATH . '/public/' . $path);
        if ($root !== false && $file !== false && dirname($file) === $root && is_file($file)
            && !unlink($file)) error_log('Không thể dọn ảnh upload cũ.');
    }
}
