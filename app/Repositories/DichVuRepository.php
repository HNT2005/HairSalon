<?php
namespace App\Repositories;

use App\Models\DichVu;

class DichVuRepository extends Repository
{
    public function all(): array { return DichVu::makeAll($this->db->all('SELECT * FROM DichVu ORDER BY trangThai, tenDV')); }
    public function active(): array { return DichVu::makeAll($this->db->all("SELECT * FROM DichVu WHERE trangThai = 'HoatDong' ORDER BY gia")); }
    public function find(int $id): ?DichVu { $r = $this->db->one('SELECT * FROM DichVu WHERE maDV = ?', [$id]); return $r ? DichVu::make($r) : null; }
    /** @param int[] $ids */
    public function findMany(array $ids): array
    {
        if (!$ids) return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        return DichVu::makeAll($this->db->all("SELECT * FROM DichVu WHERE maDV IN ($in)", array_values($ids)));
    }
    public function nameExists(string $name, int $exceptId = 0): bool
    {
        return (bool)$this->db->scalar('SELECT COUNT(*) FROM DichVu WHERE LOWER(tenDV) = LOWER(?) AND maDV <> ?', [$name, $exceptId]);
    }
    public function insert(string $name, int $price, int $duration): int
    {
        return $this->db->insert("INSERT INTO DichVu (tenDV, gia, thoiLuong, trangThai) VALUES (?,?,?,'HoatDong')", [$name, $price, $duration]);
    }
    public function update(int $id, string $name, int $price, int $duration): void
    {
        $this->db->exec('UPDATE DichVu SET tenDV = ?, gia = ?, thoiLuong = ? WHERE maDV = ?', [$name, $price, $duration, $id]);
    }
    public function setStatus(int $id, string $s): void { $this->db->exec('UPDATE DichVu SET trangThai = ? WHERE maDV = ?', [$s, $id]); }
}
