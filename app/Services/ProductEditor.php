<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use DomainException;
use Throwable;

final class ProductEditor
{
    public function save(int $id, array $data, ?array $file): void
    {
        $db = Database::connection();
        $images = new ProductImageStorage();
        $newImage = null;
        $oldImage = null;
        $committed = false;
        $db->beginTransaction();
        try {
            $lock = $db->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $query = $db->prepare('SELECT * FROM san_pham WHERE id_san_pham = ?' . $lock);
            $query->execute([$id]);
            $current = $query->fetch();
            $query->closeCursor();
            if ($current === false) throw new DomainException('Sản phẩm không còn tồn tại.');
            $category = filter_var($data['id_danh_muc'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$category || (new CategoryModel())->findById($category) === null) {
                throw new DomainException('Danh mục không tồn tại.');
            }
            $data = array_intersect_key($data, array_flip([
                'ma_san_pham', 'ten_san_pham', 'gia_san_pham', 'id_danh_muc', 'mo_ta', 'trang_thai',
            ]));
            if (!is_string($data['mo_ta'] ?? '') || mb_strlen($data['mo_ta'] ?? '', 'UTF-8') > 5000) {
                throw new DomainException('Mô tả tối đa 5000 ký tự.');
            }
            $newImage = $images->store($file);
            if ($newImage !== null) {
                $data['hinh_anh'] = $newImage;
                $oldImage = $current['hinh_anh'];
            }
            (new ProductModel())->update($id, $data);
            $db->commit();
            $committed = true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        } finally {
            if (!$committed && $newImage !== null) $images->deleteOwned($newImage);
        }
        if ($oldImage !== null) {
            // Không xóa file nếu sản phẩm khác vẫn tham chiếu ảnh đó.
            try {
                if ((new ProductModel())->findBy('hinh_anh', $oldImage) === []) $images->deleteOwned($oldImage);
            } catch (Throwable $e) { error_log('Không thể kiểm tra ảnh cũ sau khi cập nhật.'); }
        }
    }
}
