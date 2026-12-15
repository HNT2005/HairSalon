<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\{TreatmentService, CatalogService, BookingService};

/** UC06 – Thực hiện dịch vụ (thợ). */
class StylistController extends Controller
{
    public function index(): void
    {
        $t = new TreatmentService();
        $date = $this->req->str('ngay', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) $date = date('Y-m-d');
        $list = $t->schedule($this->userId(), $date);
        $this->view('stylist/index', [
            'title' => 'Lịch làm việc', 'list' => $list, 'date' => $date,
            'names' => (new BookingService())->serviceNames(array_map(fn($l) => (int)$l->maLich, $list)),
        ]);
    }

    public function show(string $id): void
    {
        $t = new TreatmentService();
        $l = $t->find((int)$id);
        if (!$l || (int)$l->maTho !== $this->userId()) { $this->flash('error', 'Đây không phải lịch được phân cho bạn.'); $this->redirect('/tho'); }
        $this->view('stylist/show', [
            'title' => 'Lịch hẹn #' . $l->maLich, 'l' => $l, 'details' => $t->details((int)$id),
            'services' => (new CatalogService())->active(),
        ]);
    }

    private function act(string $id, callable $fn, string $ok): void
    {
        $this->attempt($fn, $ok);
        $this->redirect('/tho/lich/' . (int)$id);
    }

    public function start(string $id): void
    {
        $this->act($id, fn() => (new TreatmentService())->start((int)$id, $this->userId()), 'Đã bắt đầu thực hiện dịch vụ.');
    }

    public function addService(string $id): void
    {
        $this->attempt(function () use ($id) {
            $warn = (new TreatmentService())->addService((int)$id, $this->userId(), $this->req->int('maDV'));
            $this->flash('ok', 'Đã thêm dịch vụ; thời lượng và giá được cập nhật.');
            if ($warn) $this->flash('warn', $warn);
        });
        $this->redirect('/tho/lich/' . (int)$id);
    }

    public function complete(string $id): void
    {
        $hd = 0;
        $ok = $this->attempt(function () use ($id, &$hd) {
            $hd = (new TreatmentService())->complete((int)$id, $this->userId(), $this->req->str('ghiChu'));
        });
        if ($ok) { $this->flash('ok', 'Hoàn thành! Hóa đơn #' . $hd . ' đã được chuyển cho lễ tân.'); $this->redirect('/tho'); }
        $this->redirect('/tho/lich/' . (int)$id);
    }
}
