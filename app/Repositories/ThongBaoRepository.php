<?php
namespace App\Repositories;

use App\Models\ThongBao;

class ThongBaoRepository extends Repository
{
    public function insert(int $lich, string $channel, string $title, string $content, string $when, string $status): int
    {
        return $this->db->insert('INSERT INTO ThongBao (maLich, kenh, tieuDe, noiDung, thoiGianGui, trangThai, daDoc) VALUES (?,?,?,?,?,?,0)', [$lich, $channel, $title, $content, $when, $status]);
    }
    public function setStatus(int $id, string $status, string $when): void
    {
        $this->db->exec('UPDATE ThongBao SET trangThai = ?, thoiGianGui = ? WHERE maTB = ?', [$status, $when, $id]);
    }
    /** Nhật ký cho quản lý (cả hai kênh). */
    public function recent(int $limit = 100): array
    {
        return ThongBao::makeAll($this->db->all(
            'SELECT t.*, kh.hoTen AS tenKhach, kh.soDienThoai AS sdtKhach, kh.email AS emailKhach FROM ThongBao t JOIN LichHen l ON l.maLich = t.maLich JOIN NguoiDung kh ON kh.maND = l.maKH ORDER BY t.maTB DESC LIMIT ' . (int)$limit));
    }
    /** Đã nhắc lịch này chưa (tính theo thông báo trong hệ thống, luôn được tạo). */
    public function reminderSent(int $lich): bool
    {
        return (bool)$this->db->scalar("SELECT COUNT(*) FROM ThongBao WHERE maLich = ? AND kenh = 'HeThong' AND tieuDe = 'Nhắc lịch hẹn'", [$lich]);
    }
    public function failedEmails(): array
    {
        return ThongBao::makeAll($this->db->all("SELECT * FROM ThongBao WHERE kenh = 'Email' AND trangThai = 'ThatBai' ORDER BY maTB"));
    }
    public function recipientEmail(int $lich): ?string
    {
        $e = $this->db->scalar('SELECT n.email FROM LichHen l JOIN NguoiDung n ON n.maND = l.maKH WHERE l.maLich = ?', [$lich]);
        return $e ? (string)$e : null;
    }

    // --- Thông báo trong hệ thống (khách hàng) ---
    public function forCustomer(int $kh, int $limit = 100): array
    {
        return ThongBao::makeAll($this->db->all("SELECT t.* FROM ThongBao t JOIN LichHen l ON l.maLich = t.maLich WHERE l.maKH = ? AND t.kenh = 'HeThong' ORDER BY t.maTB DESC LIMIT " . (int)$limit, [$kh]));
    }
    public function unreadCount(int $kh): int
    {
        return (int)$this->db->scalar("SELECT COUNT(*) FROM ThongBao t JOIN LichHen l ON l.maLich = t.maLich WHERE l.maKH = ? AND t.kenh = 'HeThong' AND t.daDoc = 0", [$kh]);
    }
    public function markAllRead(int $kh): void
    {
        $this->db->exec("UPDATE ThongBao SET daDoc = 1 WHERE kenh = 'HeThong' AND maLich IN (SELECT maLich FROM LichHen WHERE maKH = ?)", [$kh]);
    }
}
