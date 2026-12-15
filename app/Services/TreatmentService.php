<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Models\{LichHen, HoaDon};
use App\Repositories\{LichHenRepository, DichVuRepository, HoaDonRepository, NguoiDungRepository};

/** UC06 – Thực hiện dịch vụ (thợ). */
class TreatmentService
{
    private LichHenRepository $lich;
    private DichVuRepository $dv;
    private HoaDonRepository $hd;
    private NguoiDungRepository $users;

    public function __construct()
    {
        $this->lich = new LichHenRepository();
        $this->dv = new DichVuRepository();
        $this->hd = new HoaDonRepository();
        $this->users = new NguoiDungRepository();
    }

    private function mine(int $lichId, int $stylistId): LichHen
    {
        $l = $this->lich->find($lichId);
        if (!$l || (int)$l->maTho !== $stylistId) throw new BusinessException('Đây không phải lịch được phân cho bạn.');
        return $l;
    }

    public function schedule(int $stylistId, string $date): array { return $this->lich->forStylist($stylistId, $date); }

    public function start(int $lichId, int $stylistId): void
    {
        $l = $this->mine($lichId, $stylistId);
        if ($l->trangThai !== LichHen::DA_DEN) throw new BusinessException('Khách chưa check-in nên chưa thể bắt đầu.');
        $this->lich->setStatus($lichId, LichHen::DANG_THUC_HIEN);
    }

    /** Luồng thay thế 3a: khách dùng thêm dịch vụ. @return string|null cảnh báo (nếu làm trùng lịch sau) */
    public function addService(int $lichId, int $stylistId, int $dvId): ?string
    {
        $l = $this->mine($lichId, $stylistId);
        if ($l->trangThai !== LichHen::DANG_THUC_HIEN) throw new BusinessException('Chỉ thêm dịch vụ khi đang thực hiện.');
        $d = $this->dv->find($dvId);
        if (!$d || $d->trangThai !== 'HoatDong') throw new BusinessException('Dịch vụ không hợp lệ.');
        if ($this->lich->hasDetail($lichId, $dvId)) throw new BusinessException('Dịch vụ này đã có trong lịch hẹn.');

        $newEnd = date('Y-m-d H:i:s', strtotime($l->ketThuc) + (int)$d->thoiLuong * 60);
        $this->lich->transaction(function () use ($lichId, $d, $newEnd) {
            $this->lich->addDetail($lichId, (int)$d->maDV, (int)$d->gia);
            $this->lich->updateEnd($lichId, $newEnd);
        });
        $next = $this->lich->nextAfter($stylistId, $l->ketThuc, $lichId);
        if ($next && $next['batDau'] < $newEnd) {
            return 'Dịch vụ thêm làm lịch kéo dài đến ' . fmt_time($newEnd) . ', trùng với khách kế tiếp lúc ' . fmt_time($next['batDau']) . '. Lễ tân cần điều phối.';
        }
        return null;
    }

    /** Hoàn thành: tạo hóa đơn chuyển cho lễ tân. @return int mã hóa đơn */
    public function complete(int $lichId, int $stylistId, string $note): int
    {
        $l = $this->mine($lichId, $stylistId);
        if ($l->trangThai !== LichHen::DANG_THUC_HIEN) throw new BusinessException('Lịch hẹn chưa ở trạng thái "Đang thực hiện".');
        $note = trim($note);

        return $this->lich->transaction(function () use ($l, $lichId, $note) {
            $this->lich->setStatus($lichId, LichHen::HOAN_THANH);
            $this->lich->setNote($lichId, $note);
            if ($note !== '') {
                $old = trim((string)$this->users->find((int)$l->maKH)->ghiChuSoThich);
                $this->users->setNote((int)$l->maKH, trim($old . "\n[" . date('d/m/Y') . '] ' . $note));
            }
            $hdId = $this->hd->insert($lichId, date('Y-m-d H:i:s'));
            foreach ($this->lich->details($lichId) as $c) $this->hd->addServiceLine($hdId, (int)$c->maDV, (int)$c->donGia);
            $this->hd->setTotals($hdId, null, 0, $this->hd->subtotal($hdId));
            return $hdId;
        });
    }

    public function details(int $id): array { return $this->lich->details($id); }
    public function find(int $id): ?LichHen { return $this->lich->find($id); }
}
