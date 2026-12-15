<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Models\LichHen;
use App\Repositories\{LichHenRepository, DichVuRepository, CaLamViecRepository, NguoiDungRepository};

/** UC03 Đặt lịch, UC04 Đổi/hủy, UC05 Tiếp đón. Chứa các quy tắc về khung giờ và trùng lịch. */
class BookingService
{
    private LichHenRepository $lich;
    private DichVuRepository $dv;
    private CaLamViecRepository $ca;
    private NguoiDungRepository $users;
    private NotificationService $notify;

    public function __construct(?NotificationService $notify = null)
    {
        $this->lich = new LichHenRepository();
        $this->dv = new DichVuRepository();
        $this->ca = new CaLamViecRepository();
        $this->users = new NguoiDungRepository();
        $this->notify = $notify ?? new NotificationService();
    }

    /** @param int[] $ids */
    private function servicesOrFail(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) throw new BusinessException('Vui lòng chọn ít nhất một dịch vụ.');
        $list = $this->dv->findMany($ids);
        if (count($list) !== count($ids)) throw new BusinessException('Có dịch vụ không tồn tại.');
        foreach ($list as $d) {
            if ($d->trangThai !== 'HoatDong') throw new BusinessException('Dịch vụ "' . $d->tenDV . '" hiện đã ngừng cung cấp.');
        }
        return $list;
    }

    public function totalDuration(array $services): int { return array_sum(array_map(fn($d) => (int)$d->thoiLuong, $services)); }

    private function validDate(string $date): void
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) throw new BusinessException('Ngày không hợp lệ.');
        if ($date < date('Y-m-d')) throw new BusinessException('Không thể chọn ngày đã qua.');
        $max = date('Y-m-d', strtotime('+' . config('rules.booking_days_ahead') . ' days'));
        if ($date > $max) throw new BusinessException('Chỉ nhận đặt lịch trong ' . config('rules.booking_days_ahead') . ' ngày tới.');
    }

    /**
     * Các khung giờ trống trong ngày.
     * @param int[] $serviceIds
     * @return array<string,int[]> giờ "HH:MM" => danh sách mã thợ còn trống
     */
    public function availableSlots(int $stylistId, array $serviceIds, string $date, int $excludeLichId = 0): array
    {
        $services = $this->servicesOrFail($serviceIds);
        $this->validDate($date);
        $duration = $this->totalDuration($services);
        $step = (int)config('rules.slot_step_minutes');

        $stylistIds = $stylistId > 0 ? [$stylistId] : array_map(fn($s) => (int)$s->maND, $this->users->activeStylists());
        $now = time();
        $slots = [];
        foreach ($stylistIds as $tid) {
            $busy = $this->lich->busy($tid, $date . ' 00:00:00', $date . ' 23:59:59', $excludeLichId);
            foreach ($this->ca->forStylistOnDate($tid, $date) as $shift) {
                $t = strtotime($date . ' ' . $shift->gioBatDau);
                $end = strtotime($date . ' ' . $shift->gioKetThuc);
                for (; $t + $duration * 60 <= $end; $t += $step * 60) {
                    if ($t <= $now) continue;
                    $te = $t + $duration * 60;
                    $clash = false;
                    foreach ($busy as $b) {
                        if (strtotime($b['batDau']) < $te && strtotime($b['ketThuc']) > $t) { $clash = true; break; }
                    }
                    if (!$clash) $slots[date('H:i', $t)][] = $tid;
                }
            }
        }
        ksort($slots);
        return $slots;
    }

    /** UC03. Trả về mã lịch hẹn. @param int[] $serviceIds */
    public function book(int $customerId, array $serviceIds, int $stylistId, string $date, string $time): int
    {
        $services = $this->servicesOrFail($serviceIds);
        $this->validDate($date);
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) throw new BusinessException('Vui lòng chọn khung giờ.');
        if (!$this->users->find($customerId)) throw new BusinessException('Không tìm thấy khách hàng.');

        $duration = $this->totalDuration($services);
        $start = strtotime("$date $time");
        if ($start <= time()) throw new BusinessException('Khung giờ này đã qua.');
        $startStr = date('Y-m-d H:i:s', $start);
        $endStr = date('Y-m-d H:i:s', $start + $duration * 60);

        $lichId = $this->lich->transaction(function () use ($customerId, $services, $stylistId, $date, $time, $startStr, $endStr) {
            // Ứng viên: thợ được chọn, hoặc (3a) mọi thợ còn trống nếu khách không chọn
            $candidates = $this->availableSlots($stylistId, array_map(fn($d) => (int)$d->maDV, $services), $date)[$time] ?? [];
            if (!$candidates) {
                throw new BusinessException('Khung giờ vừa có người đặt hoặc không còn trống. Vui lòng chọn khung giờ khác.'); // 6a
            }
            $chosen = null;
            foreach ($candidates as $tid) {
                $this->lich->lockStylist($tid);
                if (!$this->lich->hasConflict($tid, $startStr, $endStr)) { $chosen = $tid; break; }
            }
            if ($chosen === null) throw new BusinessException('Khung giờ vừa có người đặt. Vui lòng chọn khung giờ khác.');

            $id = $this->lich->insert($customerId, $chosen, $startStr, $endStr);
            foreach ($services as $d) $this->lich->addDetail($id, (int)$d->maDV, (int)$d->gia);
            return $id;
        });

        $l = $this->lich->find($lichId);
        $this->notify->confirmation($l, implode(', ', array_map(fn($d) => $d->tenDV, $services)));
        return $lichId;
    }

    private function loadOwned(int $lichId, int $userId, string $role): LichHen
    {
        $l = $this->lich->find($lichId);
        if (!$l) throw new BusinessException('Không tìm thấy lịch hẹn.');
        if ($role === 'KhachHang' && (int)$l->maKH !== $userId) throw new BusinessException('Bạn không có quyền thao tác lịch hẹn này.');
        if ($l->trangThai !== LichHen::DA_XAC_NHAN) throw new BusinessException('Chỉ đổi/hủy được lịch ở trạng thái "Đã xác nhận".');
        if ($role === 'KhachHang') {
            $min = (int)config('rules.change_min_minutes');
            if (strtotime($l->batDau) - time() < $min * 60) {
                throw new BusinessException('Chỉ còn dưới ' . $min . ' phút trước giờ hẹn, vui lòng liên hệ lễ tân để được hỗ trợ.');
            }
        }
        return $l;
    }

    /** UC04 – Hủy. */
    public function cancel(int $lichId, int $userId, string $role): void
    {
        $l = $this->loadOwned($lichId, $userId, $role);
        $this->lich->setStatus($lichId, LichHen::DA_HUY);
        $this->notify->cancelled($this->lich->find($lichId));
    }

    /** UC04 – Đổi giờ (giữ nguyên thợ và dịch vụ). */
    public function reschedule(int $lichId, int $userId, string $role, string $date, string $time): void
    {
        $l = $this->loadOwned($lichId, $userId, $role);
        $this->validDate($date);
        $duration = (int)((strtotime($l->ketThuc) - strtotime($l->batDau)) / 60);
        $start = strtotime("$date $time");
        if (!preg_match('/^\d{2}:\d{2}$/', $time) || $start <= time()) throw new BusinessException('Vui lòng chọn khung giờ hợp lệ.');
        $startStr = date('Y-m-d H:i:s', $start);
        $endStr = date('Y-m-d H:i:s', $start + $duration * 60);

        $this->lich->transaction(function () use ($l, $lichId, $date, $time, $startStr, $endStr) {
            $ids = array_map(fn($c) => (int)$c->maDV, $this->lich->details($lichId));
            $slots = $this->availableSlots((int)$l->maTho, $ids, $date, $lichId);
            if (!in_array((int)$l->maTho, $slots[$time] ?? [], true)) {
                throw new BusinessException('Khung giờ mới không còn trống. Vui lòng chọn giờ khác.');
            }
            $this->lich->lockStylist((int)$l->maTho);
            if ($this->lich->hasConflict((int)$l->maTho, $startStr, $endStr, $lichId)) {
                throw new BusinessException('Khung giờ mới vừa có người đặt. Vui lòng chọn giờ khác.');
            }
            $this->lich->updateTimes($lichId, $startStr, $endStr);
        });
        $this->notify->changed($this->lich->find($lichId));
    }

    /** UC05 – Check-in. Trễ quá hạn: đánh dấu Vắng mặt, giải phóng khung giờ. */
    public function checkIn(int $lichId): void
    {
        $l = $this->lich->find($lichId);
        if (!$l) throw new BusinessException('Không tìm thấy lịch hẹn.');
        if ($l->trangThai !== LichHen::DA_XAC_NHAN) throw new BusinessException('Lịch hẹn không ở trạng thái "Đã xác nhận".');
        if (date('Y-m-d', strtotime($l->batDau)) !== date('Y-m-d')) throw new BusinessException('Chỉ check-in cho lịch hẹn trong ngày hôm nay.');
        if ($this->isLate($l)) {
            $this->lich->setStatus($lichId, LichHen::VANG_MAT);
            throw new BusinessException('Khách trễ quá ' . config('rules.late_limit_minutes') . ' phút nên lịch đã chuyển sang "Vắng mặt" và giải phóng khung giờ. Hãy tạo lịch mới nếu khách vẫn muốn làm.');
        }
        $this->lich->setStatus($lichId, LichHen::DA_DEN);
    }

    public function isLate(LichHen $l): bool
    {
        return time() > strtotime($l->batDau) + (int)config('rules.late_limit_minutes') * 60;
    }

    /** Đánh dấu Vắng mặt tất cả lịch trễ quá hạn (gọi khi lễ tân mở trang). @return int số lịch giải phóng */
    public function releaseLate(): int
    {
        $cut = date('Y-m-d H:i:s', time() - (int)config('rules.late_limit_minutes') * 60);
        $n = 0;
        foreach ($this->lich->lateConfirmed($cut) as $l) { $this->lich->setStatus((int)$l->maLich, LichHen::VANG_MAT); $n++; }
        return $n;
    }

    /** Tìm hoặc tạo khách vãng lai theo số điện thoại (UC05 luồng thay thế). Mật khẩu tạm = số điện thoại. */
    public function findOrCreateWalkIn(string $name, string $phone, string $email = ''): int
    {
        $phone = AuthService::normalizePhone($phone);
        if (!AuthService::validPhone($phone)) throw new BusinessException('Số điện thoại khách phải gồm 10 chữ số, bắt đầu bằng 0.');
        $u = $this->users->findByPhone($phone);
        if ($u) {
            if ($u->role() !== 'KhachHang') throw new BusinessException('Số điện thoại này thuộc về nhân viên.');
            if (trim($email) !== '' && AuthService::validEmail(trim($email)) && !$u->email) $this->users->setEmail((int)$u->maND, trim($email));
            return (int)$u->maND;
        }
        if (mb_strlen(trim($name)) < 2) throw new BusinessException('Khách mới: vui lòng nhập họ tên.');
        $email = trim($email);
        if ($email !== '' && !AuthService::validEmail($email)) throw new BusinessException('Email không hợp lệ.');
        return $this->users->createCustomer(trim($name), $phone, password_hash($phone, PASSWORD_DEFAULT), $email !== '' ? $email : null);
    }

    public function find(int $id): ?LichHen { return $this->lich->find($id); }
    public function details(int $id): array { return $this->lich->details($id); }
    public function serviceNames(array $ids): array { return $this->lich->serviceNames($ids); }
    public function forCustomer(int $kh): array { return $this->lich->forCustomer($kh); }
    public function onDate(string $d): array { return $this->lich->onDate($d); }
    public function search(string $phone): array { return $this->lich->searchByPhone($phone); }
}
