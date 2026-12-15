<?php
namespace App\Repositories;

use App\Models\{NguoiDung, KhachHang, NhanVien, LeTan, ThoCatToc, QuanLy};

class NguoiDungRepository extends Repository
{
    private const SELECT = 'SELECT n.*, nv.vaiTro, nv.ngayVaoLam, nv.chuyenMon, nv.tyLeHoaHong, k.diemTichLuy, k.ghiChuSoThich
        FROM NguoiDung n LEFT JOIN NhanVien nv ON nv.maND = n.maND LEFT JOIN KhachHang k ON k.maND = n.maND';

    private function make(?array $r): ?NguoiDung
    {
        if (!$r) return null;
        return match ($r['vaiTro'] ?? null) {
            'LeTan' => LeTan::make($r), 'ThoCatToc' => ThoCatToc::make($r), 'QuanLy' => QuanLy::make($r),
            default => KhachHang::make($r),
        };
    }

    public function find(int $id): ?NguoiDung { return $this->make($this->db->one(self::SELECT . ' WHERE n.maND = ?', [$id])); }
    public function findByPhone(string $p): ?NguoiDung { return $this->make($this->db->one(self::SELECT . ' WHERE n.soDienThoai = ?', [$p])); }

    public function createCustomer(string $name, string $phone, string $hash, ?string $email = null): int
    {
        return $this->transaction(function () use ($name, $phone, $hash, $email) {
            $id = $this->db->insert('INSERT INTO NguoiDung (hoTen, soDienThoai, email, matKhauHash, trangThai, soLanSai) VALUES (?,?,?,?,?,0)', [$name, $phone, $email ?: null, $hash, 'HoatDong']);
            $this->db->exec('INSERT INTO KhachHang (maND, diemTichLuy, ghiChuSoThich) VALUES (?,0,?)', [$id, '']);
            return $id;
        });
    }

    public function createStaff(string $name, string $phone, string $hash, string $role, string $spec, float $rate, string $joined, ?string $email = null): int
    {
        return $this->transaction(function () use ($name, $phone, $hash, $role, $spec, $rate, $joined, $email) {
            $id = $this->db->insert('INSERT INTO NguoiDung (hoTen, soDienThoai, email, matKhauHash, trangThai, soLanSai) VALUES (?,?,?,?,?,0)', [$name, $phone, $email ?: null, $hash, 'HoatDong']);
            $this->db->exec('INSERT INTO NhanVien (maND, vaiTro, ngayVaoLam, chuyenMon, tyLeHoaHong) VALUES (?,?,?,?,?)', [$id, $role, $joined, $spec, $rate]);
            return $id;
        });
    }

    public function updateStaff(int $id, string $name, string $phone, string $role, string $spec, float $rate): void
    {
        $this->transaction(function () use ($id, $name, $phone, $role, $spec, $rate) {
            $this->db->exec('UPDATE NguoiDung SET hoTen = ?, soDienThoai = ? WHERE maND = ?', [$name, $phone, $id]);
            $this->db->exec('UPDATE NhanVien SET vaiTro = ?, chuyenMon = ?, tyLeHoaHong = ? WHERE maND = ?', [$role, $spec, $rate, $id]);
        });
    }

    public function setEmail(int $id, ?string $email): void
    {
        $this->db->exec('UPDATE NguoiDung SET email = ? WHERE maND = ?', [$email ?: null, $id]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->exec('UPDATE NguoiDung SET trangThai = ?, soLanSai = 0 WHERE maND = ?', [$status, $id]);
    }
    public function setPassword(int $id, string $hash): void
    {
        $this->db->exec('UPDATE NguoiDung SET matKhauHash = ?, soLanSai = 0 WHERE maND = ?', [$hash, $id]);
    }
    public function increaseFailures(int $id): int
    {
        $this->db->exec('UPDATE NguoiDung SET soLanSai = soLanSai + 1 WHERE maND = ?', [$id]);
        return (int)$this->db->scalar('SELECT soLanSai FROM NguoiDung WHERE maND = ?', [$id]);
    }
    public function resetFailures(int $id): void { $this->db->exec('UPDATE NguoiDung SET soLanSai = 0 WHERE maND = ?', [$id]); }

    /** @return NhanVien[] */
    public function allStaff(): array
    {
        return array_map(fn($r) => $this->make($r), $this->db->all(self::SELECT . ' WHERE nv.maND IS NOT NULL ORDER BY nv.vaiTro, n.hoTen'));
    }
    /** @return ThoCatToc[] */
    public function activeStylists(): array
    {
        return array_map(fn($r) => $this->make($r), $this->db->all(self::SELECT . " WHERE nv.vaiTro = 'ThoCatToc' AND n.trangThai = 'HoatDong' ORDER BY n.hoTen"));
    }

    public function addPoints(int $customerId, int $pts): void
    {
        $this->db->exec('UPDATE KhachHang SET diemTichLuy = diemTichLuy + ? WHERE maND = ?', [$pts, $customerId]);
    }
    public function setNote(int $customerId, string $note): void
    {
        $this->db->exec('UPDATE KhachHang SET ghiChuSoThich = ? WHERE maND = ?', [$note, $customerId]);
    }
}
