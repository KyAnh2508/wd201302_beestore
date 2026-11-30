<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use InvalidArgumentException;
use PDOException;
use Throwable;

final class ProductModel extends Model
{
    public function getAll(string $keyword = '', bool $visibleOnly = false): array
    {
        $sql = 'SELECT sp.*, dm.ten_danh_muc
                FROM san_pham sp
                INNER JOIN danh_muc dm ON dm.id_danh_muc = sp.id_danh_muc
                WHERE 1 = 1';
        $params = [];

        if ($visibleOnly) {
            $sql .= " AND sp.trang_thai = 'hien' AND dm.trang_thai = 'hien'";
        }

        if (trim($keyword) !== '') {
            $pattern = '%' . strtr(trim($keyword), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $sql .= " AND (sp.ten_san_pham LIKE :name ESCAPE '!' OR sp.ma_san_pham LIKE :sku ESCAPE '!')";
            $params['name'] = $pattern;
            $params['sku'] = $pattern;
        }

        $sql .= ' ORDER BY sp.id_san_pham DESC';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db()->prepare(
            'SELECT sp.*, dm.ten_danh_muc
             FROM san_pham sp
             LEFT JOIN danh_muc dm ON dm.id_danh_muc = sp.id_danh_muc
             WHERE sp.id_san_pham = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function findVisibleById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db()->prepare(
            "SELECT sp.*, dm.ten_danh_muc
             FROM san_pham sp
             INNER JOIN danh_muc dm ON dm.id_danh_muc = sp.id_danh_muc
             WHERE sp.id_san_pham = :id
               AND sp.trang_thai = 'hien'
               AND dm.trang_thai = 'hien'
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function isSkuExists(string $sku, ?int $excludeProductId = null): bool
    {
        $sql = 'SELECT COUNT(*) AS total FROM san_pham WHERE UPPER(ma_san_pham) = UPPER(:sku)';
        $params = ['sku' => trim($sku)];

        if ($excludeProductId !== null && $excludeProductId > 0) {
            $sql .= ' AND id_san_pham <> :exclude_id';
            $params['exclude_id'] = $excludeProductId;
        }

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0) > 0;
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

    public function create(array $data): int
    {
        $rawSku = $data['ma_san_pham'] ?? $data['sku'] ?? '';
        $rawName = $data['ten_san_pham'] ?? $data['name'] ?? '';
        if (!is_string($rawSku) || !is_string($rawName)) {
            throw new InvalidArgumentException('Mã và tên sản phẩm phải là văn bản.');
        }
        $sku = strtoupper(trim($rawSku));
        $name = trim($rawName);
        $price = $data['gia_san_pham'] ?? $data['price'] ?? null;
        $categoryId = $data['id_danh_muc'] ?? $data['category_id'] ?? null;
        $rawImage = $data['hinh_anh'] ?? null;
        if ($rawImage !== null && !is_string($rawImage)) {
            throw new InvalidArgumentException('Đường dẫn ảnh sản phẩm không hợp lệ.');
        }
        $image = $rawImage !== null && trim($rawImage) !== '' ? trim($rawImage) : null;
        $rawDescription = $data['mo_ta'] ?? $data['description'] ?? '';
        if (!is_string($rawDescription)) {
            throw new InvalidArgumentException('Mô tả sản phẩm không hợp lệ.');
        }
        $description = trim($rawDescription);
        $requestedStatus = $data['trang_thai'] ?? 'hien';
        if (!in_array($requestedStatus, ['hien', 'an'], true)) {
            throw new InvalidArgumentException('Trạng thái sản phẩm không hợp lệ.');
        }
        $status = (string) $requestedStatus;
        if ($image !== null && mb_strlen($image, 'UTF-8') > 255) {
            throw new InvalidArgumentException('Đường dẫn ảnh sản phẩm không hợp lệ.');
        }

        if ($sku === '' || !preg_match('/^[A-Za-z0-9_-]{2,50}$/', $sku)) {
            throw new InvalidArgumentException(
                'Mã sản phẩm bắt buộc và chỉ gồm chữ, số, gạch ngang hoặc gạch dưới (2-50 ký tự).'
            );
        }

        if ($this->isSkuExists($sku)) {
            throw new InvalidArgumentException("Mã sản phẩm '{$sku}' đã tồn tại, vui lòng nhập mã khác.");
        }

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 200) {
            throw new InvalidArgumentException('Tên sản phẩm phải có từ 2 đến 200 ký tự.');
        }

        if (!is_numeric($price) || !is_finite((float) $price) || (float) $price <= 0 || (float) $price > 9999999999.99) {
            throw new InvalidArgumentException('Giá sản phẩm phải lớn hơn 0 và không vượt quá 9.999.999.999,99.');
        }

        if (filter_var($categoryId, FILTER_VALIDATE_INT) === false || (int) $categoryId <= 0) {
            throw new InvalidArgumentException('Danh mục sản phẩm không hợp lệ.');
        }
        $categoryStmt = $this->db()->prepare('SELECT COUNT(*) FROM danh_muc WHERE id_danh_muc = :id');
        $categoryStmt->execute(['id' => (int) $categoryId]);
        if ((int) $categoryStmt->fetchColumn() === 0) {
            throw new InvalidArgumentException('Danh mục sản phẩm không tồn tại.');
        }

        try {
            $stmt = $this->db()->prepare(
                'INSERT INTO san_pham (
                    ma_san_pham, ten_san_pham, gia_san_pham, id_danh_muc, hinh_anh, mo_ta, trang_thai
                ) VALUES (
                    :ma_san_pham, :ten_san_pham, :gia_san_pham, :id_danh_muc, :hinh_anh, :mo_ta, :trang_thai
                )'
            );

            $stmt->execute([
                'ma_san_pham'  => $sku,
                'ten_san_pham' => $name,
                'gia_san_pham' => round((float) $price, 2),
                'id_danh_muc'  => (int) $categoryId,
                'hinh_anh'     => $image,
                'mo_ta'        => $description,
                'trang_thai'   => $status,
            ]);

            return (int) $this->db()->lastInsertId();
        } catch (PDOException $e) {
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            if ($e->getCode() === '23000' || $driverCode === 1062) {
                throw new InvalidArgumentException("Mã sản phẩm '{$sku}' đã tồn tại, vui lòng nhập mã khác.");
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        if ($id <= 0 || $this->findById($id) === null) {
            throw new InvalidArgumentException('Sản phẩm không tồn tại.');
        }

        $name = trim((string) ($data['ten_san_pham'] ?? $data['name'] ?? ''));
        $price = $data['gia_san_pham'] ?? $data['price'] ?? null;
        $categoryId = $data['id_danh_muc'] ?? $data['category_id'] ?? null;
        $description = trim((string) ($data['mo_ta'] ?? $data['description'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException('Vui lòng nhập tên sản phẩm.');
        }
        if (!is_numeric($price) || (float) $price <= 0) {
            throw new InvalidArgumentException('Giá sản phẩm phải lớn hơn 0.');
        }
        if (filter_var($categoryId, FILTER_VALIDATE_INT) === false || (int) $categoryId <= 0) {
            throw new InvalidArgumentException('Danh mục sản phẩm không hợp lệ.');
        }

        $sql = 'UPDATE san_pham
                SET ten_san_pham = :ten_san_pham,
                    gia_san_pham = :gia_san_pham,
                    id_danh_muc = :id_danh_muc,
                    mo_ta = :mo_ta';
        $params = [
            'id'           => $id,
            'ten_san_pham' => $name,
            'gia_san_pham' => round((float) $price, 2),
            'id_danh_muc'  => (int) $categoryId,
            'mo_ta'        => $description,
        ];

        if (array_key_exists('trang_thai', $data) && in_array($data['trang_thai'], ['hien', 'an'], true)) {
            $sql .= ', trang_thai = :trang_thai';
            $params['trang_thai'] = (string) $data['trang_thai'];
        }

        if (array_key_exists('ma_san_pham', $data) && trim((string) $data['ma_san_pham']) !== '') {
            $sku = strtoupper(trim((string) $data['ma_san_pham']));
            if ($this->isSkuExists($sku, $id)) {
                throw new InvalidArgumentException("Mã sản phẩm '{$sku}' đã tồn tại ở sản phẩm khác.");
            }
            $sql .= ', ma_san_pham = :ma_san_pham';
            $params['ma_san_pham'] = $sku;
        }

        if (array_key_exists('hinh_anh', $data) && trim((string) $data['hinh_anh']) !== '') {
            $sql .= ', hinh_anh = :hinh_anh';
            $params['hinh_anh'] = trim((string) $data['hinh_anh']);
        }

        $sql .= ' WHERE id_san_pham = :id LIMIT 1';

        $stmt = $this->db()->prepare($sql);
        return $stmt->execute($params);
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