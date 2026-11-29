<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use InvalidArgumentException;
use Throwable;

final class ProductModel extends Model
{
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db()->prepare('SELECT * FROM san_pham WHERE id_san_pham = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function isReferencedInOrders(int $productId): bool
    {
        $stmt = $this->db()->prepare(
            'SELECT COUNT(*) AS total FROM order_details WHERE product_id = :product_id'
        );
        $stmt->execute(['product_id' => $productId]);
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Thêm sản phẩm mới vào bảng san_pham.
     *
     * @param array $data Dữ liệu đã validate (ten_san_pham, gia_san_pham, id_danh_muc, hinh_anh, mo_ta, so_luong)
     * @return int ID sản phẩm vừa tạo
     */
    public function create(array $data): int
    {
        $name = trim((string) ($data['ten_san_pham'] ?? ''));
        $price = $data['gia_san_pham'] ?? null;
        $categoryId = $data['id_danh_muc'] ?? null;
        $image = isset($data['hinh_anh']) && trim((string) $data['hinh_anh']) !== ''
            ? trim((string) $data['hinh_anh'])
            : null;
        $description = trim((string) ($data['mo_ta'] ?? ''));
        $stock = isset($data['so_luong']) ? (int) $data['so_luong'] : 0;

        if ($name === '') {
            throw new InvalidArgumentException('Vui lòng nhập tên sản phẩm.');
        }

        if (!is_numeric($price) || (float) $price <= 0) {
            throw new InvalidArgumentException('Giá sản phẩm phải lớn hơn 0.');
        }

        if (filter_var($categoryId, FILTER_VALIDATE_INT) === false || (int) $categoryId <= 0) {
            throw new InvalidArgumentException('Danh mục sản phẩm không hợp lệ.');
        }

        if ($stock < 0) {
            throw new InvalidArgumentException('Số lượng tồn kho không hợp lệ.');
        }

        $stmt = $this->db()->prepare(
            'INSERT INTO san_pham (
                ten_san_pham, gia_san_pham, id_danh_muc, hinh_anh, mo_ta, so_luong
            ) VALUES (
                :ten_san_pham, :gia_san_pham, :id_danh_muc, :hinh_anh, :mo_ta, :so_luong
            )'
        );

        $stmt->execute([
            'ten_san_pham' => $name,
            'gia_san_pham' => round((float) $price, 2),
            'id_danh_muc'  => (int) $categoryId,
            'hinh_anh'     => $image,
            'mo_ta'        => $description,
            'so_luong'     => $stock,
        ]);

        return (int) $this->db()->lastInsertId();
    }

    /**
     * Xóa sản phẩm theo id_san_pham.
     * Trả về thông tin bản ghi đã xóa (gồm tên file ảnh) để Controller xóa file vật lý.
     */
    public function deleteById(int $id): array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID sản phẩm không hợp lệ.');
        }

        $product = $this->findById($id);
        if ($product === null) {
            throw new InvalidArgumentException('Sản phẩm không tồn tại.');
        }

        if ($this->isReferencedInOrders($id)) {
            throw new InvalidArgumentException(
                'Không thể xóa sản phẩm vì đã phát sinh trong đơn hàng.'
            );
        }

        $pdo = $this->db();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('DELETE FROM san_pham WHERE id_san_pham = :id LIMIT 1');
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() <= 0) {
                $pdo->rollBack();
                throw new InvalidArgumentException('Không thể xóa sản phẩm.');
            }

            $pdo->commit();
            return $product;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}