<?php
namespace App\Controllers;

use App\Core\{Controller, BusinessException};
use App\Services\{BookingService, CatalogService};

/** UC03 – Đặt lịch hẹn (khách hàng). */
class BookingController extends Controller
{
    public function form(): void
    {
        $cat = new CatalogService();
        $this->view('booking/form', [
            'title' => 'Đặt lịch hẹn',
            'services' => $cat->active(),
            'stylists' => $cat->stylists(),
            'action' => '/dat-lich',
            'preselect' => array_map('intval', (array)$this->req->get('dv', [])),
            'walkIn' => false,
        ]);
    }

    public function store(): void
    {
        $id = 0;
        $ok = $this->attempt(function () use (&$id) {
            $id = (new BookingService())->book(
                $this->userId(), $this->req->arr('dichVu'), $this->req->int('maTho'),
                $this->req->str('ngay'), $this->req->str('gio')
            );
        }, '', null, '/dat-lich');
        if ($ok) {
            $this->flash('ok', 'Đặt lịch thành công! Mã lịch hẹn #' . $id . ' — chúng tôi đã gửi xác nhận tới số điện thoại của bạn.');
            $this->redirect('/lich-hen');
        }
    }

    /** JSON các khung giờ trống: dùng chung cho khách và lễ tân. */
    public function slots(): void
    {
        try {
            $ids = array_filter(array_map('intval', explode(',', $this->req->str('dv'))));
            $slots = (new BookingService())->availableSlots($this->req->int('tho'), $ids, $this->req->str('ngay'), $this->req->int('loaiTru'));
            $names = [];
            foreach ((new CatalogService())->stylists() as $s) $names[(int)$s->maND] = $s->hoTen;
            $out = [];
            foreach ($slots as $time => $tids) {
                $out[] = ['gio' => $time, 'tho' => array_map(fn($t) => ['id' => $t, 'ten' => $names[$t] ?? ''], $tids)];
            }
            $this->json(['slots' => $out]);
        } catch (BusinessException $e) {
            $this->json(['error' => $e->getMessage(), 'slots' => []], 200);
        }
    }
}
