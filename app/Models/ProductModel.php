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

    public function countProductsUsingImage(string $imagePath, ?int $excludeProductId = null): int
    {
        $trimmed = trim($imagePath);
        if ($trimmed === '') {
            return 0;
        }

        $baseName = basename($trimmed);
        $normalizedRel = 'uploads/products/' . $baseName;

        $sql = 'SELECT COUNT(*) AS total FROM san_pham
                WHERE (hinh_anh = :exact OR hinh_anh = :basename OR hinh_anh = :rel)';
        $params = [
            'exact'    => $trimmed,
            'basename' => $baseName,
            'rel'      => $normalizedRel,
        ];

        if ($excludeProductId !== null && $excludeProductId > 0) {
            $sql .= ' AND id_san_pham <> :exclude_id';
            $params['exclude_id'] = $excludeProductId;
        }

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0);
    }

    private function generateSku(): string
    {
        return 'SP' . date('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
    }

    public function create(array $data): int
    {
        $skuRaw = trim((string) ($data['ma_san_pham'] ?? $data['sku'] ?? ''));
        $sku = $skuRaw !== '' ? strtoupper($skuRaw) : $this->generateSku();

        $name = trim((string) ($data['ten_san_pham'] ?? $data['name'] ?? ''));
        $price = $data['gia_san_pham'] ?? $data['price'] ?? null;
        $categoryId = $data['id_danh_muc'] ?? $data['category_id'] ?? null;
        $image = isset($data['hinh_anh']) && trim((string) $data['hinh_anh']) !== ''
            ? trim((string) $data['hinh_anh'])
            : null;
        $description = trim((string) ($data['mo_ta'] ?? $data['description'] ?? ''));

        if (!preg_match('/^[A-Za-z0-9_-]{2,50}$/', $sku)) {
            throw new InvalidArgumentException('Mã sản phẩm chỉ gồm chữ, số, gạch ngang hoặc gạch dưới (2-50 ký tự).');
        }

        if ($name === '') {
            throw new InvalidArgumentException('Vui lòng nhập tên sản phẩm.');
        }

        if (!is_numeric($price) || (float) $price <= 0) {
            throw new InvalidArgumentException('Giá sản phẩm phải lớn hơn 0.');
        }

        if (filter_var($categoryId, FILTER_VALIDATE_INT) === false || (int) $categoryId <= 0) {
            throw new InvalidArgumentException('Danh mục sản phẩm không hợp lệ.');
        }

        $stmt = $this->db()->prepare(
            'INSERT INTO san_pham (
                ma_san_pham, ten_san_pham, gia_san_pham, id_danh_muc, hinh_anh, mo_ta
            ) VALUES (
                :ma_san_pham, :ten_san_pham, :gia_san_pham, :id_danh_muc, :hinh_anh, :mo_ta
            )'
        );

        $stmt->execute([
            'ma_san_pham'  => $sku,
            'ten_san_pham' => $name,
            'gia_san_pham' => round((float) $price, 2),
            'id_danh_muc'  => (int) $categoryId,
            'hinh_anh'     => $image,
            'mo_ta'        => $description,
        ]);

        return (int) $this->db()->lastInsertId();
    }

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