<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Models\LichHen;
use App\Repositories\{LichHenRepository, DanhGiaRepository};

/** UC08 – Xem lịch sử, đánh giá. */
class ReviewService
{
    private LichHenRepository $lich;
    private DanhGiaRepository $dg;
    public function __construct() { $this->lich = new LichHenRepository(); $this->dg = new DanhGiaRepository(); }

    /** @return array{0:array,1:array<int,string>,2:array<int,bool>} lịch, tên dịch vụ, đã đánh giá */
    public function history(int $customerId): array
    {
        $list = $this->lich->forCustomer($customerId);
        $names = $this->lich->serviceNames(array_map(fn($l) => (int)$l->maLich, $list));
        $rated = [];
        foreach ($this->dg->forCustomer($customerId) as $d) $rated[(int)$d->maLich] = $d;
        return [$list, $names, $rated];
    }

    public function review(int $customerId, int $lichId, int $stars, string $comment): void
    {
        $l = $this->lich->find($lichId);
        if (!$l || (int)$l->maKH !== $customerId) throw new BusinessException('Không tìm thấy lịch hẹn.');
        if ($l->trangThai !== LichHen::HOAN_THANH) throw new BusinessException('Chỉ đánh giá được lịch đã hoàn thành.');
        if ($this->dg->existsFor($lichId)) throw new BusinessException('Lịch hẹn này đã được đánh giá, không thể đánh giá lại.');
        if ($stars < 1 || $stars > 5) throw new BusinessException('Số sao phải từ 1 đến 5.');
        $this->dg->insert($lichId, $stars, trim($comment));
    }
}
