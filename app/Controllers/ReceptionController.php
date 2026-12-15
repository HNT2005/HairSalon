<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\{BookingService, BillingService, CatalogService};

/** Lễ tân: UC03 (đặt hộ), UC04, UC05 Tiếp đón, UC07 Thanh toán. */
class ReceptionController extends Controller
{
    private function date(): string
    {
        $d = $this->req->str('ngay', date('Y-m-d'));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : date('Y-m-d');
    }

    public function index(): void
    {
        $svc = new BookingService();
        $released = $svc->releaseLate();
        if ($released) $this->flash('warn', "Đã tự động chuyển $released lịch trễ quá " . config('rules.late_limit_minutes') . ' phút sang "Vắng mặt" và giải phóng khung giờ.');

        $phone = $this->req->str('sdt');
        $date = $this->date();
        $list = $phone !== '' ? $svc->search($phone) : $svc->onDate($date);
        $this->view('reception/index', [
            'title' => 'Lễ tân', 'list' => $list, 'date' => $date, 'phone' => $phone,
            'names' => $svc->serviceNames(array_map(fn($l) => (int)$l->maLich, $list)),
            'pending' => (new BillingService())->pending(),
            'svc' => $svc,
        ]);
    }

    public function checkIn(string $id): void
    {
        $this->attempt(fn() => (new BookingService())->checkIn((int)$id), 'Đã check-in. Thợ được thông báo.', null);
        $this->back('/le-tan');
    }

    public function absent(string $id): void
    {
        $this->attempt(function () use ($id) {
            $svc = new BookingService();
            $l = $svc->find((int)$id);
            if (!$l || $l->trangThai !== 'DaXacNhan') throw new \App\Core\BusinessException('Chỉ đánh dấu vắng mặt cho lịch "Đã xác nhận".');
            (new \App\Repositories\LichHenRepository())->setStatus((int)$id, 'VangMat');
        }, 'Đã đánh dấu vắng mặt và giải phóng khung giờ.');
        $this->back('/le-tan');
    }

    public function cancel(string $id): void
    {
        $this->attempt(fn() => (new BookingService())->cancel((int)$id, $this->userId(), 'LeTan'), 'Đã hủy lịch hẹn.');
        $this->back('/le-tan');
    }

    public function rescheduleForm(string $id): void
    {
        $svc = new BookingService();
        $l = $svc->find((int)$id);
        if (!$l) { $this->flash('error', 'Không tìm thấy lịch hẹn.'); $this->redirect('/le-tan'); }
        $this->view('booking/reschedule', [
            'title' => 'Đổi lịch hẹn', 'l' => $l, 'details' => $svc->details((int)$id),
            'action' => '/le-tan/lich/' . (int)$id . '/doi', 'back' => '/le-tan',
        ]);
    }

    public function reschedule(string $id): void
    {
        $this->attempt(fn() => (new BookingService())->reschedule((int)$id, $this->userId(), 'LeTan', $this->req->str('ngay'), $this->req->str('gio')),
            'Đã đổi lịch hẹn.', '/le-tan', '/le-tan/lich/' . (int)$id . '/doi');
    }

    public function bookForm(): void
    {
        $cat = new CatalogService();
        $this->view('booking/form', [
            'title' => 'Đặt lịch hộ khách', 'services' => $cat->active(), 'stylists' => $cat->stylists(),
            'action' => '/le-tan/dat-ho', 'preselect' => [], 'walkIn' => true,
        ]);
    }

    public function bookStore(): void
    {
        $svc = new BookingService();
        $id = 0;
        $ok = $this->attempt(function () use ($svc, &$id) {
            $kh = $svc->findOrCreateWalkIn($this->req->str('hoTen'), $this->req->str('soDienThoai'), $this->req->str('email'));
            $id = $svc->book($kh, $this->req->arr('dichVu'), $this->req->int('maTho'), $this->req->str('ngay'), $this->req->str('gio'));
        }, '', null, '/le-tan/dat-ho');
        if ($ok) {
            $this->flash('ok', 'Đã tạo lịch hẹn #' . $id . ' cho khách. Khách mới có mật khẩu tạm là số điện thoại.');
            $this->redirect('/le-tan');
        }
    }

    // ---- Thanh toán ----
    public function invoices(): void
    {
        $b = new BillingService();
        $this->view('reception/invoices', ['title' => 'Hóa đơn', 'pending' => $b->pending(), 'paid' => $b->paidToday()]);
    }

    public function invoice(string $id): void
    {
        $b = new BillingService();
        $h = $b->find((int)$id);
        if (!$h) { $this->flash('error', 'Không tìm thấy hóa đơn.'); $this->redirect('/le-tan/hoa-don'); }
        $this->view('reception/invoice', [
            'title' => 'Hóa đơn #' . $h->maHD, 'h' => $h, 'lines' => $b->lines((int)$id),
            'payments' => $b->payments((int)$id), 'products' => $b->products(), 'methods' => BillingService::METHODS,
        ]);
    }

    private function inv(string $id, callable $fn, string $ok): void
    {
        $this->attempt($fn, $ok);
        $this->redirect('/le-tan/hoa-don/' . (int)$id);
    }

    public function addProduct(string $id): void
    {
        $this->inv($id, fn() => (new BillingService())->addProduct((int)$id, $this->req->int('maSP'), $this->req->int('soLuong', 1)), 'Đã thêm sản phẩm.');
    }
    public function removeLine(string $id): void
    {
        $this->inv($id, fn() => (new BillingService())->removeLine((int)$id, $this->req->int('maCT')), 'Đã bỏ dòng sản phẩm.');
    }
    public function promo(string $id): void
    {
        if ($this->req->post('xoa')) { $this->inv($id, fn() => (new BillingService())->clearPromo((int)$id), 'Đã bỏ mã khuyến mãi.'); return; }
        $this->inv($id, fn() => (new BillingService())->applyPromo((int)$id, $this->req->str('maKM')), 'Đã áp dụng mã khuyến mãi.');
    }
    public function pay(string $id): void
    {
        $this->inv($id, fn() => (new BillingService())->pay((int)$id, $this->req->str('phuongThuc'), $this->req->str('maGiaoDich')), 'Thanh toán thành công. Đã trừ kho, cộng điểm tích lũy và ghi hoa hồng.');
    }
}
