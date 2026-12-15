<?php
namespace App\Repositories;

use App\Models\DanhGia;

class DanhGiaRepository extends Repository
{
    public function existsFor(int $lich): bool { return (bool)$this->db->scalar('SELECT COUNT(*) FROM DanhGia WHERE maLich = ?', [$lich]); }
    public function insert(int $lich, int $stars, string $comment): int
    {
        return $this->db->insert('INSERT INTO DanhGia (maLich, soSao, nhanXet) VALUES (?,?,?)', [$lich, $stars, $comment]);
    }
    public function forCustomer(int $kh): array
    {
        return DanhGia::makeAll($this->db->all('SELECT d.* FROM DanhGia d JOIN LichHen l ON l.maLich = d.maLich WHERE l.maKH = ?', [$kh]));
    }
    public function averageByStylist(): array
    {
        $out = [];
        foreach ($this->db->all('SELECT l.maTho, AVG(d.soSao) AS tb, COUNT(*) AS n FROM DanhGia d JOIN LichHen l ON l.maLich = d.maLich GROUP BY l.maTho') as $r) {
            $out[(int)$r['maTho']] = ['avg' => round((float)$r['tb'], 1), 'n' => (int)$r['n']];
        }
        return $out;
    }
}
