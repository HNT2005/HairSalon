<?php
namespace App\Repositories;

use App\Models\CaLamViec;

class CaLamViecRepository extends Repository
{
    public function forStylistOnDate(int $stylistId, string $date): array
    {
        return CaLamViec::makeAll($this->db->all('SELECT * FROM CaLamViec WHERE maTho = ? AND ngay = ? ORDER BY gioBatDau', [$stylistId, $date]));
    }
    public function stylistIdsWorkingOn(string $date): array
    {
        return array_map('intval', array_column($this->db->all('SELECT DISTINCT maTho FROM CaLamViec WHERE ngay = ?', [$date]), 'maTho'));
    }
    public function range(string $from, string $to): array
    {
        return CaLamViec::makeAll($this->db->all('SELECT c.*, n.hoTen AS tenTho FROM CaLamViec c JOIN NguoiDung n ON n.maND = c.maTho WHERE c.ngay BETWEEN ? AND ? ORDER BY c.ngay, n.hoTen, c.gioBatDau', [$from, $to]));
    }
    public function overlaps(int $stylistId, string $date, string $start, string $end): bool
    {
        return (bool)$this->db->scalar('SELECT COUNT(*) FROM CaLamViec WHERE maTho = ? AND ngay = ? AND gioBatDau < ? AND gioKetThuc > ?', [$stylistId, $date, $end, $start]);
    }
    public function insert(int $stylistId, string $date, string $start, string $end): int
    {
        return $this->db->insert('INSERT INTO CaLamViec (maTho, ngay, gioBatDau, gioKetThuc) VALUES (?,?,?,?)', [$stylistId, $date, $start, $end]);
    }
    public function find(int $id): ?CaLamViec { $r = $this->db->one('SELECT * FROM CaLamViec WHERE maCa = ?', [$id]); return $r ? CaLamViec::make($r) : null; }
    public function delete(int $id): void { $this->db->exec('DELETE FROM CaLamViec WHERE maCa = ?', [$id]); }
    /** Số lịch hẹn còn hiệu lực nằm trong ca. */
    public function activeAppointmentsInShift(CaLamViec $c): int
    {
        return (int)$this->db->scalar(
            "SELECT COUNT(*) FROM LichHen WHERE maTho = ? AND trangThai IN ('DaXacNhan','DaDen','DangThucHien') AND batDau >= ? AND batDau < ?",
            [$c->maTho, $c->ngay . ' ' . $c->gioBatDau, $c->ngay . ' ' . $c->gioKetThuc]
        );
    }
}
