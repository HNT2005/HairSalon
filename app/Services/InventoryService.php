<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Repositories\SanPhamRepository;

/** UC11 – Quản lý kho. */
class InventoryService
{
    private SanPhamRepository $repo;
    public function __construct() { $this->repo = new SanPhamRepository(); }

    public function all(): array { return $this->repo->all(); }

    public function create(string $name, int $price, int $qty): int
    {
        $name = trim($name);
        if ($name === '') throw new BusinessException('Vui lòng nhập tên sản phẩm.');
        if ($price < 0) throw new BusinessException('Giá bán không hợp lệ.');
        if ($qty < 0) throw new BusinessException('Số lượng ban đầu không hợp lệ.');
        if ($this->repo->nameExists($name)) throw new BusinessException('Sản phẩm đã có trong danh mục.');
        return $this->repo->insert($name, $price, $qty);
    }
    public function update(int $id, string $name, int $price): void
    {
        if (!$this->repo->find($id)) throw new BusinessException('Sản phẩm không tồn tại.');
        if (trim($name) === '' || $price < 0) throw new BusinessException('Tên hoặc giá không hợp lệ.');
        $this->repo->update($id, trim($name), $price);
    }
    /** @param string $type 'nhap' | 'xuat' */
    public function move(int $id, string $type, int $qty): void
    {
        $p = $this->repo->find($id);
        if (!$p) throw new BusinessException('Sản phẩm không tồn tại.');
        if ($qty < 1) throw new BusinessException('Số lượng phải lớn hơn 0.');
        if ($type === 'xuat') {
            if ($qty > (int)$p->soLuongTon) throw new BusinessException('Số xuất (' . $qty . ') lớn hơn số tồn (' . $p->soLuongTon . ').');
            $this->repo->changeStock($id, -$qty);
        } elseif ($type === 'nhap') {
            $this->repo->changeStock($id, $qty);
        } else {
            throw new BusinessException('Thao tác không hợp lệ.');
        }
    }
    /** Kiểm kê: đặt số lượng tồn thực tế. */
    public function stocktake(int $id, int $actual): void
    {
        $p = $this->repo->find($id);
        if (!$p) throw new BusinessException('Sản phẩm không tồn tại.');
        if ($actual < 0) throw new BusinessException('Số lượng kiểm kê không hợp lệ.');
        $this->repo->changeStock($id, $actual - (int)$p->soLuongTon);
    }
}
