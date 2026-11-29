<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use InvalidArgumentException;
use Throwable;

final class CategoryModel extends Model
{
    public function getAll(): array
    {
        $stmt = $this->db()->query('SELECT * FROM danh_muc ORDER BY id_danh_muc DESC');
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db()->prepare('SELECT * FROM danh_muc WHERE id_danh_muc = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function countProductsInCategory(int $categoryId): int
    {
        $stmt = $this->db()->prepare(
            'SELECT COUNT(*) AS total FROM san_pham WHERE id_danh_muc = :category_id'
        );
        $stmt->execute(['category_id' => $categoryId]);
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0);
    }

    public function deleteById(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID danh mục không hợp lệ.');
        }

        if ($this->findById($id) === null) {
            throw new InvalidArgumentException('Danh mục không tồn tại.');
        }

        if ($this->countProductsInCategory($id) > 0) {
            throw new InvalidArgumentException(
                'Không thể xóa danh mục vì vẫn còn sản phẩm thuộc danh mục này.'
            );
        }

        $pdo = $this->db();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('DELETE FROM danh_muc WHERE id_danh_muc = :id LIMIT 1');
            $stmt->execute(['id' => $id]);

            if ($stmt->rowCount() <= 0) {
                $pdo->rollBack();
                return false;
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}