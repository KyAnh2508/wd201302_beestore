<?php
declare(strict_types=1);

namespace App\Models;

<<<<<<< HEAD
use DomainException;
use InvalidArgumentException;

final class ProductModel extends BaseModel
{
    protected string $table = 'san_pham';
    protected string $primaryKey = 'id_san_pham';
    protected array $fillable = [
        'id_danh_muc', 'ma_san_pham', 'ten_san_pham', 'mo_ta',
        'gia_san_pham', 'hinh_anh', 'so_luong_kho', 'trang_thai',
    ];

    /**
     * Dùng cho cửa hàng; visibleOnly=false để admin xem cả sản phẩm ẩn.
     * Sắp xếp chỉ nhận các giá trị trong danh sách cho phép.
     */
    public function getAll(
        string $keyword = '',
        ?int $categoryId = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        string $sort = 'newest',
        bool $visibleOnly = true
    ): array {
        $sorts = [
            'newest' => 'p.id_san_pham DESC',
            'price_asc' => 'p.gia_san_pham ASC, p.id_san_pham DESC',
            'price_desc' => 'p.gia_san_pham DESC, p.id_san_pham DESC',
            'name' => 'p.ten_san_pham ASC, p.id_san_pham ASC',
        ];
        if (!isset($sorts[$sort])) {
            throw new InvalidArgumentException('Cách sắp xếp không hợp lệ.');
        }
        foreach ([$minPrice, $maxPrice] as $price) {
            if ($price !== null && (!is_finite($price) || $price < 0)) {
                throw new DomainException('Giá lọc phải là số không âm.');
            }
        }
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            throw new DomainException('Giá thấp nhất không được lớn hơn giá cao nhất.');
        }
        if ($categoryId !== null && $categoryId < 1) {
            throw new DomainException('ID danh mục không hợp lệ.');
        }

        $sql = 'SELECT p.*, d.ten_danh_muc FROM san_pham p
                INNER JOIN danh_muc d ON d.id_danh_muc = p.id_danh_muc WHERE 1=1';
        $params = [];
        if ($visibleOnly) {
            $sql .= " AND p.trang_thai = 'hien' AND d.trang_thai = 'hien'";
        }
        if (trim($keyword) !== '') {
            // Tìm chuỗi literal: % và _ người dùng nhập không trở thành wildcard.
            $sql .= " AND p.ten_san_pham LIKE :keyword ESCAPE '!'";
            $params['keyword'] = '%' . strtr(trim($keyword), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        if ($categoryId !== null) {
            $sql .= ' AND p.id_danh_muc = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($minPrice !== null) {
            $sql .= ' AND p.gia_san_pham >= :min_price';
            $params['min_price'] = $minPrice;
        }
        if ($maxPrice !== null) {
            $sql .= ' AND p.gia_san_pham <= :max_price';
            $params['max_price'] = $maxPrice;
        }
        $statement = $this->db()->prepare($sql . ' ORDER BY ' . $sorts[$sort]);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function getByCategory(int $categoryId): array
    {
        return $this->getAll(categoryId: $categoryId);
    }

    /** Chi tiết phía cửa hàng không hiển thị sản phẩm/danh mục đã ẩn. */
    public function findVisibleById(int $id): ?array
    {
        $statement = $this->db()->prepare(
            "SELECT p.*, d.ten_danh_muc FROM san_pham p
             INNER JOIN danh_muc d ON d.id_danh_muc = p.id_danh_muc
             WHERE p.id_san_pham = :id AND p.trang_thai = 'hien' AND d.trang_thai = 'hien' LIMIT 1"
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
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
        foreach (['ten_san_pham' => 200, 'ma_san_pham' => 50] as $field => $maxLength) {
            if ($creating || array_key_exists($field, $data)) {
                if (!is_string($data[$field] ?? null) || trim($data[$field]) === ''
                    || mb_strlen(trim($data[$field]), 'UTF-8') > $maxLength) {
                    throw new DomainException("{$field} phải có từ 1 đến {$maxLength} ký tự.");
                }
                $data[$field] = trim($data[$field]);
            }
        }
        if ($creating || array_key_exists('gia_san_pham', $data)) {
            $price = $data['gia_san_pham'] ?? null;
            if (!is_numeric($price) || !is_finite((float) $price) || (float) $price < 0
                || (float) $price > 9999999999.99) {
                throw new DomainException('Giá sản phẩm không hợp lệ.');
            }
        }
        foreach (['id_danh_muc' => 1, 'so_luong_kho' => 0] as $field => $minimum) {
            if (($creating && $field === 'id_danh_muc') || array_key_exists($field, $data)) {
                if (filter_var($data[$field] ?? null, FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => $minimum, 'max_range' => 2147483647]]) === false) {
                    throw new DomainException("{$field} phải là số nguyên từ {$minimum} đến 2147483647.");
                }
            }
        }
        if (array_key_exists('trang_thai', $data) && !in_array($data['trang_thai'], ['hien', 'an'], true)) {
            throw new DomainException('Trạng thái sản phẩm phải là hien hoặc an.');
        }

        return $data;
    }
}
=======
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
>>>>>>> tuan-kiet
