<?php
declare(strict_types=1);

namespace App\Models;

<<<<<<< HEAD
use DomainException;

final class CategoryModel extends BaseModel
{
    protected string $table = 'danh_muc';
    protected string $primaryKey = 'id_danh_muc';
    protected array $fillable = ['ten_danh_muc', 'mo_ta', 'trang_thai'];

    public function getAll(bool $visibleOnly = true, string $keyword = ''): array
    {
        $sql = 'SELECT * FROM danh_muc WHERE 1=1';
        $params = [];
        if ($visibleOnly) {
            $sql .= " AND trang_thai = 'hien'";
        }
        if ($keyword !== '') {
            $sql .= " AND ten_danh_muc LIKE :keyword ESCAPE '!'";
            $params['keyword'] = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        $statement = $this->db()->prepare($sql . ' ORDER BY ten_danh_muc ASC, id_danh_muc ASC');
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function create(array $data): string
    {
        return parent::create($this->validate($data, true));
    }

    public function update(int|string $id, array $data): bool
    {
        return parent::update($id, $this->validate($data, false));
    }

    private function validate(array $data, bool $creating): array
    {
        if ($creating || array_key_exists('ten_danh_muc', $data)) {
            if (!is_string($data['ten_danh_muc'] ?? null)
                || trim($data['ten_danh_muc']) === ''
                || mb_strlen(trim($data['ten_danh_muc']), 'UTF-8') > 100) {
                throw new DomainException('Tên danh mục phải có từ 1 đến 100 ký tự.');
            }
            $data['ten_danh_muc'] = trim($data['ten_danh_muc']);
        }
        if (array_key_exists('trang_thai', $data) && !in_array($data['trang_thai'], ['hien', 'an'], true)) {
            throw new DomainException('Trạng thái danh mục phải là hien hoặc an.');
        }

        return $data;
    }
}
=======
use App\Core\Model;
use InvalidArgumentException;
use Throwable;

final class CategoryModel extends Model
{
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        // Đổi tên bảng/khóa chính nếu nhóm dùng tên khác (ví dụ: danh_muc / id_danh_muc hoặc categories / id)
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

    /**
     * Xóa danh mục: chặn nếu id không hợp lệ, không tồn tại, hoặc còn sản phẩm trực thuộc.
     */
    public function deleteById(int $id): bool
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID danh mục không hợp lệ.');
        }

        $category = $this->findById($id);
        if ($category === null) {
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
>>>>>>> tuan-kiet
