<?php
namespace App\Repositories;

use App\Models\{HoaDon, ChiTietHoaDon, ThanhToan};

class HoaDonRepository extends Repository
{
    private const SELECT = 'SELECT h.*, l.maKH, l.maTho, l.batDau, kh.hoTen AS tenKhach, kh.soDienThoai AS sdtKhach, t.hoTen AS tenTho
        FROM HoaDon h JOIN LichHen l ON l.maLich = h.maLich
        JOIN NguoiDung kh ON kh.maND = l.maKH JOIN NguoiDung t ON t.maND = l.maTho';

    public function find(int $id): ?HoaDon { $r = $this->db->one(self::SELECT . ' WHERE h.maHD = ?', [$id]); return $r ? HoaDon::make($r) : null; }
    public function findByLich(int $lich): ?HoaDon { $r = $this->db->one(self::SELECT . ' WHERE h.maLich = ?', [$lich]); return $r ? HoaDon::make($r) : null; }
    public function pending(): array { return HoaDon::makeAll($this->db->all(self::SELECT . " WHERE h.trangThai = 'ChoThanhToan' ORDER BY h.ngayLap")); }
    public function paidOn(string $date): array { return HoaDon::makeAll($this->db->all(self::SELECT . " WHERE h.trangThai = 'DaThanhToan' AND h.ngayLap >= ? AND h.ngayLap < ? ORDER BY h.ngayLap DESC", [$date . ' 00:00:00', $date . ' 23:59:59'])); }

    public function insert(int $lich, string $when): int
    {
        return $this->db->insert("INSERT INTO HoaDon (maLich, maKM, ngayLap, giamGia, tongTien, trangThai) VALUES (?, NULL, ?, 0, 0, 'ChoThanhToan')", [$lich, $when]);
    }
    public function lines(int $hd): array
    {
        return ChiTietHoaDon::makeAll($this->db->all(
            'SELECT c.*, d.tenDV, s.tenSP FROM ChiTietHoaDon c LEFT JOIN DichVu d ON d.maDV = c.maDV LEFT JOIN SanPham s ON s.maSP = c.maSP WHERE c.maHD = ? ORDER BY c.maCT', [$hd]));
    }
    public function addServiceLine(int $hd, int $dv, int $price): void
    {
        $this->db->exec('INSERT INTO ChiTietHoaDon (maHD, maDV, maSP, soLuong, donGia) VALUES (?,?,NULL,1,?)', [$hd, $dv, $price]);
    }
    public function productLine(int $hd, int $sp): ?ChiTietHoaDon
    {
        $r = $this->db->one('SELECT * FROM ChiTietHoaDon WHERE maHD = ? AND maSP = ?', [$hd, $sp]);
        return $r ? ChiTietHoaDon::make($r) : null;
    }
    public function addProductLine(int $hd, int $sp, int $qty, int $price): void
    {
        $this->db->exec('INSERT INTO ChiTietHoaDon (maHD, maDV, maSP, soLuong, donGia) VALUES (?,NULL,?,?,?)', [$hd, $sp, $qty, $price]);
    }
    public function setLineQty(int $ct, int $qty): void { $this->db->exec('UPDATE ChiTietHoaDon SET soLuong = ? WHERE maCT = ?', [$qty, $ct]); }
    public function deleteLine(int $ct, int $hd): void { $this->db->exec('DELETE FROM ChiTietHoaDon WHERE maCT = ? AND maHD = ? AND maSP IS NOT NULL', [$ct, $hd]); }
    public function subtotal(int $hd): int { return (int)$this->db->scalar('SELECT COALESCE(SUM(soLuong * donGia), 0) FROM ChiTietHoaDon WHERE maHD = ?', [$hd]); }
    public function setTotals(int $hd, ?string $promo, int $discount, int $total): void
    {
        $this->db->exec('UPDATE HoaDon SET maKM = ?, giamGia = ?, tongTien = ? WHERE maHD = ?', [$promo, $discount, $total, $hd]);
    }
    public function markPaid(int $hd, string $when): void { $this->db->exec("UPDATE HoaDon SET trangThai = 'DaThanhToan', ngayLap = ? WHERE maHD = ?", [$when, $hd]); }

    public function addPayment(int $hd, int $amount, string $method, string $when, string $result): int
    {
        return $this->db->insert('INSERT INTO ThanhToan (maHD, soTien, phuongThuc, thoiGian, ketQua) VALUES (?,?,?,?,?)', [$hd, $amount, $method, $when, $result]);
    }
    public function payments(int $hd): array { return ThanhToan::makeAll($this->db->all('SELECT * FROM ThanhToan WHERE maHD = ? ORDER BY thoiGian', [$hd])); }
    public function forCustomer(int $kh): array { return HoaDon::makeAll($this->db->all(self::SELECT . ' WHERE l.maKH = ? ORDER BY h.ngayLap DESC', [$kh])); }
}
