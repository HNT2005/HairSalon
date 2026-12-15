<?php
namespace App\Services;

use App\Models\LichHen;
use App\Repositories\{ThongBaoRepository, LichHenRepository};

/**
 * UC14 – Gửi xác nhận và nhắc lịch qua EMAIL và THÔNG BÁO TRONG HỆ THỐNG.
 *  - Thông báo trong hệ thống: luôn được lưu (khách xem ở mục "Thông báo").
 *  - Email: gửi qua EmailGateway nếu khách có email; lỗi thì ghi "ThatBai" và gửi lại sau.
 */
class NotificationService
{
    private ThongBaoRepository $repo;
    public function __construct(private ?EmailGateway $mail = null)
    {
        $this->repo = new ThongBaoRepository();
        $this->mail ??= config('mail.driver') === 'mail' ? new PhpMailGateway() : new LogEmailGateway();
    }

    private function send(int $lichId, string $title, string $text): void
    {
        $now = date('Y-m-d H:i:s');
        $this->repo->insert($lichId, 'HeThong', $title, $text, $now, 'DaGui');

        $to = $this->repo->recipientEmail($lichId);
        if ($to === null) return; // khách chưa có email: chỉ có thông báo trong hệ thống
        $id = $this->repo->insert($lichId, 'Email', $title, $text, $now, 'ChoGui');
        try {
            $this->mail->send($to, '[' . config('app.name') . '] ' . $title, $text);
            $this->repo->setStatus($id, 'DaGui', date('Y-m-d H:i:s'));
        } catch (\Throwable $e) {
            $this->repo->setStatus($id, 'ThatBai', date('Y-m-d H:i:s')); // ghi lỗi, gửi lại sau
        }
    }

    public function confirmation(LichHen $l, string $services): void
    {
        $this->send((int)$l->maLich, 'Xác nhận lịch hẹn', 'Lịch hẹn #' . $l->maLich . ' lúc ' . fmt_dt($l->batDau) . ' (' . $services . ') đã được xác nhận.');
    }
    public function changed(LichHen $l): void
    {
        $this->send((int)$l->maLich, 'Đổi lịch hẹn', 'Lịch hẹn #' . $l->maLich . ' đã được dời sang ' . fmt_dt($l->batDau) . '.');
    }
    public function cancelled(LichHen $l): void
    {
        $this->send((int)$l->maLich, 'Hủy lịch hẹn', 'Lịch hẹn #' . $l->maLich . ' lúc ' . fmt_dt($l->batDau) . ' đã được hủy.');
    }

    /** Nhắc cho các lịch trong vòng $hours giờ tới và gửi lại email thất bại. @return int số thông báo đã xử lý */
    public function sendDueReminders(int $hours = 24): int
    {
        $lichRepo = new LichHenRepository();
        $count = 0;
        foreach ($lichRepo->confirmedBetween(date('Y-m-d H:i:s'), date('Y-m-d H:i:s', strtotime("+$hours hours"))) as $l) {
            if ($this->repo->reminderSent((int)$l->maLich)) continue;
            $this->send((int)$l->maLich, 'Nhắc lịch hẹn', 'Bạn có lịch cắt tóc lúc ' . fmt_dt($l->batDau) . ' (lịch #' . $l->maLich . '). Hẹn gặp bạn tại ' . config('app.name') . '!');
            $count++;
        }
        foreach ($this->repo->failedEmails() as $tb) {
            $to = $this->repo->recipientEmail((int)$tb->maLich);
            if ($to === null) continue;
            try {
                $this->mail->send($to, '[' . config('app.name') . '] ' . $tb->tieuDe, $tb->noiDung);
                $this->repo->setStatus((int)$tb->maTB, 'DaGui', date('Y-m-d H:i:s'));
                $count++;
            } catch (\Throwable $e) { /* giữ ThatBai, thử lại lần sau */ }
        }
        return $count;
    }

    public function recent(): array { return $this->repo->recent(); }
    public function forCustomer(int $kh): array { return $this->repo->forCustomer($kh); }
    public function unread(int $kh): int { return $this->repo->unreadCount($kh); }
    public function markAllRead(int $kh): void { $this->repo->markAllRead($kh); }
}

interface EmailGateway
{
    /** @throws \Throwable khi gửi thất bại */
    public function send(string $to, string $subject, string $body): void;
}

/** Bản demo: ghi nội dung email vào storage/logs/mail.log. */
class LogEmailGateway implements EmailGateway
{
    public function send(string $to, string $subject, string $body): void
    {
        $dir = ROOT_PATH . '/storage/logs';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        file_put_contents($dir . '/mail.log', '[' . date('c') . "] To: $to | $subject | $body\n", FILE_APPEND);
    }
}

/** Gửi thật bằng mail() của PHP (cần cấu hình sendmail/SMTP trên máy chủ). Đổi 'mail.driver' => 'mail'. */
class PhpMailGateway implements EmailGateway
{
    public function send(string $to, string $subject, string $body): void
    {
        $headers = "From: " . config('mail.from') . "\r\nContent-Type: text/plain; charset=UTF-8";
        if (!@mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers)) {
            throw new \RuntimeException('mail() trả về false');
        }
    }
}
