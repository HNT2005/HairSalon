<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\{CatalogService, StaffService, InventoryService, PromotionService, ReportService, NotificationService};

/** Quản lý: UC09 Dịch vụ, UC10 Nhân viên/ca, UC11 Kho, UC12 Khuyến mãi, UC13 Thống kê, UC14 Thông báo. */
class AdminController extends Controller
{
    private function done(string $path, callable $fn, string $ok): void
    {
        $this->attempt($fn, $ok);
        $this->redirect($path);
    }

    public function dashboard(): void
    {
        $r = (new ReportService())->report(date('Y-m-01'), date('Y-m-d'));
        $this->view('admin/dashboard', ['title' => 'Quản lý', 'r' => $r, 'low' => array_filter((new InventoryService())->all(), fn($p) => (int)$p->soLuongTon <= 5)]);
    }

    // UC09
    public function services(): void
    {
        $this->view('admin/services', ['title' => 'Dịch vụ', 'services' => (new CatalogService())->all()]);
    }
    public function serviceSave(): void
    {
        $id = $this->req->int('maDV');
        $c = new CatalogService();
        $this->done('/quan-ly/dich-vu', fn() => $id
            ? $c->update($id, $this->req->str('tenDV'), $this->req->int('gia'), $this->req->int('thoiLuong'))
            : $c->create($this->req->str('tenDV'), $this->req->int('gia'), $this->req->int('thoiLuong')),
            $id ? 'Đã cập nhật dịch vụ.' : 'Đã thêm dịch vụ mới.');
    }
    public function serviceToggle(string $id): void
    {
        $this->done('/quan-ly/dich-vu', fn() => (new CatalogService())->toggle((int)$id), 'Đã đổi trạng thái dịch vụ.');
    }

    // UC10
    public function staff(): void
    {
        $this->view('admin/staff', ['title' => 'Nhân viên', 'staff' => (new StaffService())->all()]);
    }
    public function staffSave(): void
    {
        $id = $this->req->int('maND');
        $s = new StaffService();
        $this->done('/quan-ly/nhan-vien', fn() => $id
            ? $s->update($id, $this->req->str('hoTen'), $this->req->str('soDienThoai'), $this->req->str('vaiTro'), $this->req->str('chuyenMon'), (float)$this->req->str('tyLeHoaHong', '0'))
            : $s->create($this->req->str('hoTen'), $this->req->str('soDienThoai'), (string)$this->req->post('matKhau'), $this->req->str('vaiTro'), $this->req->str('chuyenMon'), (float)$this->req->str('tyLeHoaHong', '0')),
            $id ? 'Đã cập nhật hồ sơ nhân viên.' : 'Đã thêm nhân viên.');
    }
    public function staffLock(string $id): void
    {
        $this->done('/quan-ly/nhan-vien', fn() => (new StaffService())->toggleLock((int)$id, $this->userId()), 'Đã đổi trạng thái tài khoản.');
    }
    public function shifts(): void
    {
        $from = $this->req->str('tu', date('Y-m-d'));
        $to = $this->req->str('den', date('Y-m-d', strtotime('+6 days')));
        $s = new StaffService();
        $this->view('admin/shifts', ['title' => 'Ca làm', 'shifts' => $s->shifts($from, $to), 'stylists' => $s->stylists(), 'from' => $from, 'to' => $to]);
    }
    public function shiftAdd(): void
    {
        $this->done('/quan-ly/ca-lam', fn() => (new StaffService())->addShift($this->req->int('maTho'), $this->req->str('ngay'), $this->req->str('gioBatDau'), $this->req->str('gioKetThuc')), 'Đã thêm ca làm.');
    }
    public function shiftGenerate(): void
    {
        $this->done('/quan-ly/ca-lam', function () {
            $n = (new StaffService())->generateStandardShifts(max(1, min(30, $this->req->int('soNgay', 7))));
            $this->flash('ok', "Đã tạo $n ca (09:00–20:00).");
        }, '');
    }
    public function shiftDelete(string $id): void
    {
        $this->done('/quan-ly/ca-lam', fn() => (new StaffService())->deleteShift((int)$id), 'Đã xóa ca làm.');
    }

    // UC11
    public function inventory(): void
    {
        $this->view('admin/inventory', ['title' => 'Kho', 'products' => (new InventoryService())->all()]);
    }
    public function inventoryCreate(): void
    {
        $this->done('/quan-ly/kho', fn() => (new InventoryService())->create($this->req->str('tenSP'), $this->req->int('giaBan'), $this->req->int('soLuong')), 'Đã thêm sản phẩm.');
    }
    public function inventoryMove(string $id): void
    {
        $this->done('/quan-ly/kho', fn() => (new InventoryService())->move((int)$id, $this->req->str('loai'), $this->req->int('soLuong')), 'Đã cập nhật tồn kho.');
    }
    public function inventoryStocktake(string $id): void
    {
        $this->done('/quan-ly/kho', fn() => (new InventoryService())->stocktake((int)$id, $this->req->int('thucTe')), 'Đã kiểm kê và điều chỉnh tồn kho.');
    }

    // UC12
    public function promotions(): void
    {
        $this->view('admin/promotions', ['title' => 'Khuyến mãi', 'list' => (new PromotionService())->all()]);
    }
    public function promotionSave(): void
    {
        $p = new PromotionService();
        $edit = $this->req->str('suaMa');
        $this->done('/quan-ly/khuyen-mai', fn() => $edit !== ''
            ? $p->update($edit, $this->req->int('phanTram'), $this->req->str('tuNgay'), $this->req->str('denNgay'))
            : $p->create($this->req->str('maKM'), $this->req->int('phanTram'), $this->req->str('tuNgay'), $this->req->str('denNgay')),
            $edit !== '' ? 'Đã cập nhật chương trình.' : 'Đã tạo chương trình khuyến mãi.');
    }
    public function promotionEnd(): void
    {
        $this->done('/quan-ly/khuyen-mai', fn() => (new PromotionService())->endNow($this->req->str('maKM')), 'Đã kết thúc sớm chương trình.');
    }

    // UC13
    public function report(): void
    {
        $from = $this->req->str('tu', date('Y-m-01'));
        $to = $this->req->str('den', date('Y-m-d'));
        $r = null;
        $this->attempt(function () use (&$r, $from, $to) { $r = (new ReportService())->report($from, $to); });
        $this->view('admin/report', ['title' => 'Thống kê', 'r' => $r, 'from' => $from, 'to' => $to]);
    }

    // UC14
    public function notifications(): void
    {
        $this->view('admin/notifications', ['title' => 'Thông báo', 'list' => (new NotificationService())->recent()]);
    }
    public function notificationsSend(): void
    {
        $this->done('/quan-ly/thong-bao', function () {
            $n = (new NotificationService())->sendDueReminders(24);
            $this->flash('ok', "Đã xử lý $n thông báo (nhắc lịch trong 24 giờ tới và gửi lại tin thất bại).");
        }, '');
    }
}
