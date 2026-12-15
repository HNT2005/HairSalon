<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Repositories\{DichVuRepository, NguoiDungRepository, DanhGiaRepository};

/** UC09 – Quản lý dịch vụ; cung cấp danh mục cho trang chủ/đặt lịch. */
class CatalogService
{
    private DichVuRepository $repo;
    public function __construct() { $this->repo = new DichVuRepository(); }

    public function all(): array { return $this->repo->all(); }
    public function active(): array { return $this->repo->active(); }
    public function find(int $id) { return $this->repo->find($id); }
    public function stylists(): array { return (new NguoiDungRepository())->activeStylists(); }
    public function ratings(): array { return (new DanhGiaRepository())->averageByStylist(); }

    private function validate(string $name, int $price, int $duration, int $exceptId): string
    {
        $name = trim($name);
        if ($name === '') throw new BusinessException('Vui lòng nhập tên dịch vụ.');
        if ($price <= 0) throw new BusinessException('Giá phải lớn hơn 0.');
        if ($duration < 5 || $duration > 480) throw new BusinessException('Thời lượng phải từ 5 đến 480 phút.');
        if ($this->repo->nameExists($name, $exceptId)) throw new BusinessException('Tên dịch vụ đã tồn tại.');
        return $name;
    }

    public function create(string $name, int $price, int $duration): int
    {
        return $this->repo->insert($this->validate($name, $price, $duration, 0), $price, $duration);
    }
    public function update(int $id, string $name, int $price, int $duration): void
    {
        if (!$this->repo->find($id)) throw new BusinessException('Dịch vụ không tồn tại.');
        $this->repo->update($id, $this->validate($name, $price, $duration, $id), $price, $duration);
    }
    /** Ngừng cung cấp = ẩn khỏi màn hình đặt lịch. */
    public function toggle(int $id): void
    {
        $d = $this->repo->find($id);
        if (!$d) throw new BusinessException('Dịch vụ không tồn tại.');
        $this->repo->setStatus($id, $d->trangThai === 'HoatDong' ? 'Ngung' : 'HoatDong');
    }
}
