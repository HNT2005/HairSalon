<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Repositories\ThongKeRepository;

/** UC13 – Thống kê doanh thu, hoa hồng, dịch vụ phổ biến. */
class ReportService
{
    private ThongKeRepository $repo;
    public function __construct() { $this->repo = new ThongKeRepository(); }

    public function report(string $from, string $to): array
    {
        foreach ([$from, $to] as $d) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || !strtotime($d)) throw new BusinessException('Khoảng thời gian không hợp lệ.');
        if ($to < $from) throw new BusinessException('Ngày kết thúc phải sau ngày bắt đầu.');

        $totals = $this->repo->totals($from, $to);
        $stylists = array_map(function ($r) {
            $r['hoaHong'] = (int)round($r['doanhThuDV'] * (float)$r['tyLeHoaHong'] / 100);
            return $r;
        }, $this->repo->byStylist($from, $to));

        return [
            'totals' => $totals,
            'stylists' => $stylists,
            'tongHoaHong' => array_sum(array_column($stylists, 'hoaHong')),
            'popular' => $this->repo->popularServices($from, $to),
            'byDay' => $this->repo->revenueByDay($from, $to),
            'empty' => (int)$totals['soHD'] === 0,
        ];
    }
}
