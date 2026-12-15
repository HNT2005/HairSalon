<?php
namespace App\Repositories;

/** Truy vấn tổng hợp cho UC13 – Thống kê. */
class ThongKeRepository extends Repository
{
    public function totals(string $from, string $to): array
    {
        $r = $this->db->one("SELECT COUNT(*) AS soHD, COALESCE(SUM(tongTien),0) AS doanhThu, COALESCE(SUM(giamGia),0) AS giamGia
            FROM HoaDon WHERE trangThai = 'DaThanhToan' AND ngayLap >= ? AND ngayLap < ?", [$from . ' 00:00:00', $to . ' 23:59:59']);
        return $r ?: ['soHD' => 0, 'doanhThu' => 0, 'giamGia' => 0];
    }
    /** Doanh thu dịch vụ theo thợ (làm cơ sở tính hoa hồng). */
    public function byStylist(string $from, string $to): array
    {
        return $this->db->all("SELECT n.maND, n.hoTen, nv.tyLeHoaHong,
                COUNT(DISTINCT h.maHD) AS soHD,
                COALESCE(SUM(CASE WHEN c.maDV IS NOT NULL THEN c.soLuong * c.donGia ELSE 0 END), 0) AS doanhThuDV
            FROM HoaDon h
            JOIN LichHen l ON l.maLich = h.maLich
            JOIN NguoiDung n ON n.maND = l.maTho
            JOIN NhanVien nv ON nv.maND = n.maND
            JOIN ChiTietHoaDon c ON c.maHD = h.maHD
            WHERE h.trangThai = 'DaThanhToan' AND h.ngayLap >= ? AND h.ngayLap < ?
            GROUP BY n.maND, n.hoTen, nv.tyLeHoaHong ORDER BY doanhThuDV DESC", [$from . ' 00:00:00', $to . ' 23:59:59']);
    }
    public function popularServices(string $from, string $to, int $limit = 8): array
    {
        return $this->db->all("SELECT d.maDV, d.tenDV, SUM(c.soLuong) AS soLan, SUM(c.soLuong * c.donGia) AS doanhThu
            FROM ChiTietHoaDon c JOIN HoaDon h ON h.maHD = c.maHD JOIN DichVu d ON d.maDV = c.maDV
            WHERE h.trangThai = 'DaThanhToan' AND h.ngayLap >= ? AND h.ngayLap < ?
            GROUP BY d.maDV, d.tenDV ORDER BY soLan DESC, doanhThu DESC LIMIT " . (int)$limit, [$from . ' 00:00:00', $to . ' 23:59:59']);
    }
    public function revenueByDay(string $from, string $to): array
    {
        return $this->db->all("SELECT substr(ngayLap, 1, 10) AS ngay, SUM(tongTien) AS doanhThu FROM HoaDon
            WHERE trangThai = 'DaThanhToan' AND ngayLap >= ? AND ngayLap < ? GROUP BY substr(ngayLap, 1, 10) ORDER BY ngay", [$from . ' 00:00:00', $to . ' 23:59:59']);
    }
}
