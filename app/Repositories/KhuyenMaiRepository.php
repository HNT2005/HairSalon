<?php
namespace App\Repositories;

use App\Models\KhuyenMai;

class KhuyenMaiRepository extends Repository
{
    public function all(): array { return KhuyenMai::makeAll($this->db->all('SELECT * FROM KhuyenMai ORDER BY ngayKetThuc DESC, maKM')); }
    public function find(string $code): ?KhuyenMai { $r = $this->db->one('SELECT * FROM KhuyenMai WHERE UPPER(maKM) = UPPER(?)', [$code]); return $r ? KhuyenMai::make($r) : null; }
    public function insert(string $code, int $pct, string $from, string $to): void
    {
        $this->db->exec('INSERT INTO KhuyenMai (maKM, phanTramGiam, ngayBatDau, ngayKetThuc) VALUES (?,?,?,?)', [$code, $pct, $from, $to]);
    }
    public function update(string $code, int $pct, string $from, string $to): void
    {
        $this->db->exec('UPDATE KhuyenMai SET phanTramGiam = ?, ngayBatDau = ?, ngayKetThuc = ? WHERE maKM = ?', [$pct, $from, $to, $code]);
    }
    public function endOn(string $code, string $date): void { $this->db->exec('UPDATE KhuyenMai SET ngayKetThuc = ? WHERE maKM = ?', [$date, $code]); }
}
