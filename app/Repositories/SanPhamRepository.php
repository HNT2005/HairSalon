<?php
namespace App\Repositories;

use App\Models\SanPham;

class SanPhamRepository extends Repository
{
    public function all(): array { return SanPham::makeAll($this->db->all('SELECT * FROM SanPham ORDER BY tenSP')); }
    public function find(int $id): ?SanPham { $r = $this->db->one('SELECT * FROM SanPham WHERE maSP = ?', [$id]); return $r ? SanPham::make($r) : null; }
    public function nameExists(string $n): bool { return (bool)$this->db->scalar('SELECT COUNT(*) FROM SanPham WHERE LOWER(tenSP) = LOWER(?)', [$n]); }
    public function insert(string $name, int $price, int $qty): int { return $this->db->insert('INSERT INTO SanPham (tenSP, giaBan, soLuongTon) VALUES (?,?,?)', [$name, $price, $qty]); }
    public function changeStock(int $id, int $delta): void { $this->db->exec('UPDATE SanPham SET soLuongTon = soLuongTon + ? WHERE maSP = ?', [$delta, $id]); }
    public function update(int $id, string $name, int $price): void { $this->db->exec('UPDATE SanPham SET tenSP = ?, giaBan = ? WHERE maSP = ?', [$name, $price, $id]); }
}
