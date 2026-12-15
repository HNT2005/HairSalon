<?php
namespace App\Repositories;

use App\Models\{LichHen, ChiTietLichHen};

class LichHenRepository extends Repository
{
    private const SELECT = 'SELECT l.*, kh.hoTen AS tenKhach, kh.soDienThoai AS sdtKhach, t.hoTen AS tenTho,
            k.ghiChuSoThich AS ghiChuKhach,
            (SELECT SUM(c.donGia) FROM ChiTietLichHen c WHERE c.maLich = l.maLich) AS tongTamTinh
        FROM LichHen l
        JOIN NguoiDung kh ON kh.maND = l.maKH
        JOIN KhachHang k ON k.maND = l.maKH
        JOIN NguoiDung t ON t.maND = l.maTho';

    public function find(int $id): ?LichHen { $r = $this->db->one(self::SELECT . ' WHERE l.maLich = ?', [$id]); return $r ? LichHen::make($r) : null; }

    public function findForUpdate(int $id): ?LichHen
    {
        $r = $this->db->one('SELECT * FROM LichHen WHERE maLich = ?' . $this->db->forUpdate(), [$id]);
        return $r ? LichHen::make($r) : null;
    }

    public function details(int $id): array
    {
        return ChiTietLichHen::makeAll($this->db->all('SELECT c.*, d.tenDV, d.thoiLuong FROM ChiTietLichHen c JOIN DichVu d ON d.maDV = c.maDV WHERE c.maLich = ? ORDER BY d.tenDV', [$id]));
    }

    /** Tên các dịch vụ của nhiều lịch (để hiển thị danh sách). @return array<int,string> */
    public function serviceNames(array $lichIds): array
    {
        if (!$lichIds) return [];
        $in = implode(',', array_fill(0, count($lichIds), '?'));
        $out = [];
        foreach ($this->db->all("SELECT c.maLich, d.tenDV FROM ChiTietLichHen c JOIN DichVu d ON d.maDV = c.maDV WHERE c.maLich IN ($in) ORDER BY d.tenDV", array_values($lichIds)) as $r) {
            $out[(int)$r['maLich']][] = $r['tenDV'];
        }
        return array_map(fn($a) => implode(', ', $a), $out);
    }

    public function insert(int $kh, int $tho, string $start, string $end): int
    {
        return $this->db->insert("INSERT INTO LichHen (maKH, maTho, batDau, ketThuc, trangThai, ghiChu) VALUES (?,?,?,?,'DaXacNhan','')", [$kh, $tho, $start, $end]);
    }
    public function addDetail(int $lich, int $dv, int $price): void
    {
        $this->db->exec("INSERT INTO ChiTietLichHen (maLich, maDV, donGia, ghiChu) VALUES (?,?,?,'')", [$lich, $dv, $price]);
    }
    public function hasDetail(int $lich, int $dv): bool
    {
        return (bool)$this->db->scalar('SELECT COUNT(*) FROM ChiTietLichHen WHERE maLich = ? AND maDV = ?', [$lich, $dv]);
    }
    public function updateTimes(int $id, string $start, string $end): void { $this->db->exec('UPDATE LichHen SET batDau = ?, ketThuc = ? WHERE maLich = ?', [$start, $end, $id]); }
    public function updateEnd(int $id, string $end): void { $this->db->exec('UPDATE LichHen SET ketThuc = ? WHERE maLich = ?', [$end, $id]); }
    public function setStatus(int $id, string $s): void { $this->db->exec('UPDATE LichHen SET trangThai = ? WHERE maLich = ?', [$s, $id]); }
    public function setNote(int $id, string $note): void { $this->db->exec('UPDATE LichHen SET ghiChu = ? WHERE maLich = ?', [$note, $id]); }

    /** Lịch còn chiếm giờ của thợ trong ngày [from, to). */
    public function busy(int $stylistId, string $from, string $to, int $excludeId = 0): array
    {
        return $this->db->all(
            "SELECT batDau, ketThuc FROM LichHen WHERE maTho = ? AND maLich <> ? AND trangThai IN ('DaXacNhan','DaDen','DangThucHien','HoanThanh') AND batDau < ? AND ketThuc > ?",
            [$stylistId, $excludeId, $to, $from]
        );
    }
    public function hasConflict(int $stylistId, string $start, string $end, int $excludeId = 0): bool
    {
        return (bool)$this->db->scalar(
            "SELECT COUNT(*) FROM LichHen WHERE maTho = ? AND maLich <> ? AND trangThai IN ('DaXacNhan','DaDen','DangThucHien','HoanThanh') AND batDau < ? AND ketThuc > ?",
            [$stylistId, $excludeId, $end, $start]
        );
    }
    /** Khóa hàng nhân viên để tuần tự hóa các lần đặt lịch cùng một thợ (MySQL). */
    public function lockStylist(int $stylistId): void
    {
        $this->db->scalar('SELECT maND FROM NhanVien WHERE maND = ?' . $this->db->forUpdate(), [$stylistId]);
    }

    public function forCustomer(int $kh): array { return LichHen::makeAll($this->db->all(self::SELECT . ' WHERE l.maKH = ? ORDER BY l.batDau DESC', [$kh])); }
    public function onDate(string $date): array { return LichHen::makeAll($this->db->all(self::SELECT . ' WHERE l.batDau >= ? AND l.batDau < ? ORDER BY l.batDau', [$date . ' 00:00:00', $date . ' 23:59:59'])); }
    public function forStylist(int $tho, string $date): array
    {
        return LichHen::makeAll($this->db->all(self::SELECT . " WHERE l.maTho = ? AND l.batDau >= ? AND l.batDau < ? AND l.trangThai <> 'DaHuy' ORDER BY l.batDau", [$tho, $date . ' 00:00:00', $date . ' 23:59:59']));
    }
    public function searchByPhone(string $phone): array
    {
        return LichHen::makeAll($this->db->all(self::SELECT . " WHERE kh.soDienThoai LIKE ? AND l.trangThai IN ('DaXacNhan','DaDen','DangThucHien') ORDER BY l.batDau", ['%' . $phone . '%']));
    }
    public function nextAfter(int $tho, string $end, int $exclude): ?array
    {
        return $this->db->one("SELECT batDau FROM LichHen WHERE maTho = ? AND maLich <> ? AND batDau >= ? AND trangThai IN ('DaXacNhan','DaDen') ORDER BY batDau LIMIT 1", [$tho, $exclude, $end]);
    }
    /** Lịch đã xác nhận nhưng khách trễ quá hạn. */
    public function lateConfirmed(string $cutoff): array
    {
        return LichHen::makeAll($this->db->all("SELECT * FROM LichHen WHERE trangThai = 'DaXacNhan' AND batDau < ?", [$cutoff]));
    }
    /** Lịch xác nhận trong khoảng thời gian (dùng cho nhắc lịch). */
    public function confirmedBetween(string $from, string $to): array
    {
        return LichHen::makeAll($this->db->all("SELECT * FROM LichHen WHERE trangThai = 'DaXacNhan' AND batDau >= ? AND batDau < ?", [$from, $to]));
    }
    public function completedWithoutReview(int $kh): int
    {
        return (int)$this->db->scalar("SELECT COUNT(*) FROM LichHen l WHERE l.maKH = ? AND l.trangThai = 'HoanThanh' AND NOT EXISTS (SELECT 1 FROM DanhGia d WHERE d.maLich = l.maLich)", [$kh]);
    }
}
