<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\{BookingService, ReviewService, NotificationService, AuthService, ProfileService};

/** Khu vực của khách: UC04 Đổi/hủy, UC08 Lịch sử và đánh giá. */
class AccountController extends Controller
{
    public function appointments(): void
    {
        [$list, $names, $rated] = (new ReviewService())->history($this->userId());
        $this->view('account/appointments', [
            'title' => 'Lịch hẹn của tôi', 'list' => $list, 'names' => $names, 'rated' => $rated,
            'canChangeUntil' => time() + (int)config('rules.change_min_minutes') * 60,
        ]);
    }

    public function cancel(string $id): void
    {
        $this->attempt(fn() => (new BookingService())->cancel((int)$id, $this->userId(), 'KhachHang'), 'Đã hủy lịch hẹn.', '/lich-hen', '/lich-hen');
    }

    public function rescheduleForm(string $id): void
    {
        $svc = new BookingService();
        $l = $svc->find((int)$id);
        if (!$l || (int)$l->maKH !== $this->userId()) { $this->flash('error', 'Không tìm thấy lịch hẹn.'); $this->redirect('/lich-hen'); }
        $this->view('booking/reschedule', [
            'title' => 'Đổi lịch hẹn', 'l' => $l, 'details' => $svc->details((int)$id),
            'action' => '/lich-hen/' . (int)$id . '/doi', 'back' => '/lich-hen',
        ]);
    }

    public function reschedule(string $id): void
    {
        $this->attempt(fn() => (new BookingService())->reschedule((int)$id, $this->userId(), 'KhachHang', $this->req->str('ngay'), $this->req->str('gio')),
            'Đã đổi lịch hẹn. Chúng tôi đã gửi thông báo cho bạn.', '/lich-hen', '/lich-hen/' . (int)$id . '/doi');
    }

    public function review(string $id): void
    {
        $this->attempt(fn() => (new ReviewService())->review($this->userId(), (int)$id, $this->req->int('soSao'), $this->req->str('nhanXet')),
            'Cảm ơn bạn đã đánh giá!', '/lich-hen', '/lich-hen');
    }

    public function notifications(): void
    {
        $n = new NotificationService();
        $list = $n->forCustomer($this->userId());
        $this->view('account/notifications', ['title' => 'Thông báo', 'list' => $list]);
        $n->markAllRead($this->userId()); // hiển thị theo trạng thái cũ, rồi đánh dấu đã đọc
    }

    public function markRead(): void
    {
        (new NotificationService())->markAllRead($this->userId());
        $this->redirect('/thong-bao');
    }

    public function profile(): void
    {
        $this->view('account/profile', ['title' => 'Tài khoản', 'me' => (new ProfileService())->get($this->userId())]);
    }

    public function saveProfile(): void
    {
        $this->attempt(fn() => (new ProfileService())->updateEmail($this->userId(), $this->req->str('email')), 'Đã cập nhật email nhận thông báo.', '/tai-khoan', '/tai-khoan');
    }
}
