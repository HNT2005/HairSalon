<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Models\NguoiDung;
use App\Repositories\{NguoiDungRepository, CaLamViecRepository};

/** UC10 – Quản lý nhân viên, ca làm. */
class StaffService
{
    private NguoiDungRepository $users;
    private CaLamViecRepository $ca;
    public function __construct() { $this->users = new NguoiDungRepository(); $this->ca = new CaLamViecRepository(); }

    public function all(): array { return $this->users->allStaff(); }
    public function stylists(): array { return $this->users->activeStylists(); }
    public function find(int $id) { return $this->users->find($id); }
    public function shifts(string $from, string $to): array { return $this->ca->range($from, $to); }

    private function check(string $name, string $phone, string $role, float $rate, int $exceptId): string
    {
        $phone = AuthService::normalizePhone($phone);
        if (mb_strlen(trim($name)) < 2) throw new BusinessException('Vui lòng nhập họ tên nhân viên.');
        if (!AuthService::validPhone($phone)) throw new BusinessException('Số điện thoại phải gồm 10 chữ số, bắt đầu bằng 0.');
        if (!in_array($role, ['LeTan', 'ThoCatToc', 'QuanLy'], true)) throw new BusinessException('Vai trò không hợp lệ.');
        if ($rate < 0 || $rate > 100) throw new BusinessException('Tỷ lệ hoa hồng phải từ 0 đến 100%.');
        $u = $this->users->findByPhone($phone);
        if ($u && (int)$u->maND !== $exceptId) throw new BusinessException('Số điện thoại đã được sử dụng.');
        return $phone;
    }

    public function create(string $name, string $phone, string $password, string $role, string $spec, float $rate): int
    {
        $phone = $this->check($name, $phone, $role, $rate, 0);
        if (strlen($password) < 6) throw new BusinessException('Mật khẩu phải có ít nhất 6 ký tự.');
        return $this->users->createStaff(trim($name), $phone, password_hash($password, PASSWORD_DEFAULT), $role, trim($spec), $rate, date('Y-m-d'));
    }
    public function update(int $id, string $name, string $phone, string $role, string $spec, float $rate): void
    {
        if (!$this->users->find($id)) throw new BusinessException('Không tìm thấy nhân viên.');
        $phone = $this->check($name, $phone, $role, $rate, $id);
        $this->users->updateStaff($id, trim($name), $phone, $role, trim($spec), $rate);
    }
    public function toggleLock(int $id, int $actorId): void
    {
        $u = $this->users->find($id);
        if (!$u) throw new BusinessException('Không tìm thấy nhân viên.');
        if ($id === $actorId) throw new BusinessException('Bạn không thể tự khóa tài khoản của mình.');
        $this->users->setStatus($id, $u->isLocked() ? NguoiDung::HOAT_DONG : NguoiDung::TAM_KHOA);
    }

    /** Thêm ca. Trùng ca: báo lỗi. */
    public function addShift(int $stylistId, string $date, string $start, string $end): void
    {
        $u = $this->users->find($stylistId);
        if (!$u || $u->role() !== 'ThoCatToc') throw new BusinessException('Vui lòng chọn một thợ cắt tóc.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) throw new BusinessException('Ngày không hợp lệ.');
        if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) throw new BusinessException('Giờ không hợp lệ.');
        if ($end <= $start) throw new BusinessException('Giờ kết thúc phải sau giờ bắt đầu.');
        if ($this->ca->overlaps($stylistId, $date, $start . ':00', $end . ':00')) throw new BusinessException('Trùng ca làm của thợ này trong ngày. Vui lòng chọn lại.');
        $this->ca->insert($stylistId, $date, $start . ':00', $end . ':00');
    }
    public function deleteShift(int $id): void
    {
        $c = $this->ca->find($id);
        if (!$c) throw new BusinessException('Không tìm thấy ca làm.');
        if ($this->ca->activeAppointmentsInShift($c) > 0) throw new BusinessException('Ca này còn lịch hẹn của khách, hãy xử lý lịch hẹn trước khi xóa ca.');
        $this->ca->delete($id);
    }
    /** Xếp ca chuẩn cho mọi thợ trong $days ngày tới. @return int số ca đã tạo */
    public function generateStandardShifts(int $days, string $from = '09:00', string $to = '20:00'): int
    {
        $n = 0;
        foreach ($this->users->activeStylists() as $s) {
            for ($i = 0; $i < $days; $i++) {
                $d = date('Y-m-d', strtotime("+$i days"));
                if (!$this->ca->overlaps((int)$s->maND, $d, $from . ':00', $to . ':00')) { $this->ca->insert((int)$s->maND, $d, $from . ':00', $to . ':00'); $n++; }
            }
        }
        return $n;
    }
}
