<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Repositories\KhuyenMaiRepository;

/** UC12 – Quản lý khuyến mãi. */
class PromotionService
{
    private KhuyenMaiRepository $repo;
    public function __construct() { $this->repo = new KhuyenMaiRepository(); }
    public function all(): array { return $this->repo->all(); }

    private function check(int $pct, string $from, string $to): void
    {
        if ($pct < 1 || $pct > 100) throw new BusinessException('Mức giảm phải từ 1% đến 100%.');
        if (!strtotime($from) || !strtotime($to)) throw new BusinessException('Vui lòng nhập đủ ngày bắt đầu và ngày kết thúc.');
        if ($to < $from) throw new BusinessException('Ngày kết thúc không được trước ngày bắt đầu.');
    }
    public function create(string $code, int $pct, string $from, string $to): void
    {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9_-]{3,20}$/', $code)) throw new BusinessException('Mã gồm 3–20 ký tự chữ/số (không dấu, không khoảng trắng).');
        $this->check($pct, $from, $to);
        if ($this->repo->find($code)) throw new BusinessException('Mã khuyến mãi đã tồn tại.');
        $this->repo->insert($code, $pct, $from, $to);
    }
    public function update(string $code, int $pct, string $from, string $to): void
    {
        if (!$this->repo->find($code)) throw new BusinessException('Mã khuyến mãi không tồn tại.');
        $this->check($pct, $from, $to);
        $this->repo->update($code, $pct, $from, $to);
    }
    /** Kết thúc sớm: hết hiệu lực từ hôm qua. */
    public function endNow(string $code): void
    {
        $km = $this->repo->find($code);
        if (!$km) throw new BusinessException('Mã khuyến mãi không tồn tại.');
        $this->repo->endOn($km->maKM, max($km->ngayBatDau, date('Y-m-d', strtotime('-1 day'))));
    }
}
