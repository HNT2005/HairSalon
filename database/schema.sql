-- =====================================================================
-- Hệ thống quản lý Hair Salon – lược đồ MySQL (Bảng 23 trong báo cáo)
-- Cách dùng: import file này bằng phpMyAdmin, hoặc: mysql -u root < database/schema.sql
-- Sau đó chạy:  php database/install.php --seed   để nạp dữ liệu mẫu
-- =====================================================================
CREATE DATABASE IF NOT EXISTS hairsalon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hairsalon;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS DanhGia, ThongBao, ThanhToan, ChiTietHoaDon, HoaDon, KhuyenMai, SanPham,
    ChiTietLichHen, LichHen, DichVu, CaLamViec, NhanVien, KhachHang, NguoiDung;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE NguoiDung (
    maND         INT AUTO_INCREMENT PRIMARY KEY,
    hoTen        VARCHAR(100) NOT NULL,
    soDienThoai  VARCHAR(15)  NOT NULL UNIQUE,
    email        VARCHAR(100) NULL,                          -- nhận xác nhận/nhắc lịch qua Email
    matKhauHash  VARCHAR(255) NOT NULL,
    trangThai    VARCHAR(20)  NOT NULL DEFAULT 'HoatDong',   -- HoatDong | TamKhoa
    soLanSai     INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE KhachHang (
    maND          INT PRIMARY KEY,
    diemTichLuy   INT NOT NULL DEFAULT 0,
    ghiChuSoThich TEXT,
    FOREIGN KEY (maND) REFERENCES NguoiDung(maND) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE NhanVien (
    maND        INT PRIMARY KEY,
    vaiTro      VARCHAR(20) NOT NULL,                        -- LeTan | ThoCatToc | QuanLy
    ngayVaoLam  DATE NOT NULL,
    chuyenMon   VARCHAR(150) NOT NULL DEFAULT '',
    tyLeHoaHong DECIMAL(5,2) NOT NULL DEFAULT 0,             -- % trên doanh thu dịch vụ
    FOREIGN KEY (maND) REFERENCES NguoiDung(maND) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE CaLamViec (
    maCa       INT AUTO_INCREMENT PRIMARY KEY,
    maTho      INT NOT NULL,
    ngay       DATE NOT NULL,
    gioBatDau  TIME NOT NULL,
    gioKetThuc TIME NOT NULL,
    FOREIGN KEY (maTho) REFERENCES NhanVien(maND),
    INDEX idx_ca_tho_ngay (maTho, ngay)
) ENGINE=InnoDB;

CREATE TABLE DichVu (
    maDV      INT AUTO_INCREMENT PRIMARY KEY,
    tenDV     VARCHAR(100) NOT NULL,
    gia       INT NOT NULL,
    thoiLuong INT NOT NULL,                                  -- phút
    trangThai VARCHAR(20) NOT NULL DEFAULT 'HoatDong'        -- HoatDong | Ngung
) ENGINE=InnoDB;

CREATE TABLE LichHen (
    maLich    INT AUTO_INCREMENT PRIMARY KEY,
    maKH      INT NOT NULL,
    maTho     INT NOT NULL,
    batDau    DATETIME NOT NULL,
    ketThuc   DATETIME NOT NULL,
    trangThai VARCHAR(20) NOT NULL DEFAULT 'DaXacNhan',      -- DaXacNhan|DaDen|DangThucHien|HoanThanh|DaHuy|VangMat
    ghiChu    TEXT,                                          -- ghi chú của thợ khi hoàn thành (bổ sung)
    FOREIGN KEY (maKH)  REFERENCES KhachHang(maND),
    FOREIGN KEY (maTho) REFERENCES NhanVien(maND),
    INDEX idx_lich_tho (maTho, batDau),
    INDEX idx_lich_kh (maKH)
) ENGINE=InnoDB;

CREATE TABLE ChiTietLichHen (
    maLich INT NOT NULL,
    maDV   INT NOT NULL,
    donGia INT NOT NULL,
    ghiChu VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (maLich, maDV),
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich) ON DELETE CASCADE,
    FOREIGN KEY (maDV)   REFERENCES DichVu(maDV)
) ENGINE=InnoDB;

CREATE TABLE SanPham (
    maSP       INT AUTO_INCREMENT PRIMARY KEY,
    tenSP      VARCHAR(100) NOT NULL,
    giaBan     INT NOT NULL,
    soLuongTon INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE KhuyenMai (
    maKM         VARCHAR(20) PRIMARY KEY,
    phanTramGiam INT  NOT NULL,
    ngayBatDau   DATE NOT NULL,
    ngayKetThuc  DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE HoaDon (
    maHD      INT AUTO_INCREMENT PRIMARY KEY,
    maLich    INT NOT NULL UNIQUE,
    maKM      VARCHAR(20) NULL,
    ngayLap   DATETIME NOT NULL,
    giamGia   INT NOT NULL DEFAULT 0,
    tongTien  INT NOT NULL DEFAULT 0,
    trangThai VARCHAR(20) NOT NULL DEFAULT 'ChoThanhToan',   -- ChoThanhToan | DaThanhToan
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich),
    FOREIGN KEY (maKM)   REFERENCES KhuyenMai(maKM)
) ENGINE=InnoDB;

CREATE TABLE ChiTietHoaDon (
    maCT    INT AUTO_INCREMENT PRIMARY KEY,
    maHD    INT NOT NULL,
    maDV    INT NULL,
    maSP    INT NULL,
    soLuong INT NOT NULL DEFAULT 1,
    donGia  INT NOT NULL,
    FOREIGN KEY (maHD) REFERENCES HoaDon(maHD) ON DELETE CASCADE,
    FOREIGN KEY (maDV) REFERENCES DichVu(maDV),
    FOREIGN KEY (maSP) REFERENCES SanPham(maSP),
    CHECK ((maDV IS NULL) <> (maSP IS NULL))                 -- mỗi dòng đúng một dịch vụ hoặc một sản phẩm
) ENGINE=InnoDB;

CREATE TABLE ThanhToan (
    maTT       INT AUTO_INCREMENT PRIMARY KEY,
    maHD       INT NOT NULL,
    soTien     INT NOT NULL,
    phuongThuc VARCHAR(20) NOT NULL,                         -- TienMat|ChuyenKhoan|The|ViDienTu
    thoiGian   DATETIME NOT NULL,
    ketQua     VARCHAR(20) NOT NULL,                         -- ThanhCong | ThatBai
    FOREIGN KEY (maHD) REFERENCES HoaDon(maHD)
) ENGINE=InnoDB;

CREATE TABLE ThongBao (
    maTB        INT AUTO_INCREMENT PRIMARY KEY,
    maLich      INT NOT NULL,
    kenh        VARCHAR(20) NOT NULL DEFAULT 'HeThong',      -- HeThong (thông báo trong hệ thống) | Email
    tieuDe      VARCHAR(150) NOT NULL DEFAULT '',
    noiDung     VARCHAR(500) NOT NULL,
    thoiGianGui DATETIME NOT NULL,
    trangThai   VARCHAR(20) NOT NULL,                        -- ChoGui | DaGui | ThatBai
    daDoc       TINYINT NOT NULL DEFAULT 0,                  -- chỉ dùng cho kênh HeThong
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich)
) ENGINE=InnoDB;

CREATE TABLE DanhGia (
    maDG   INT AUTO_INCREMENT PRIMARY KEY,
    maLich INT NOT NULL UNIQUE,
    soSao  INT NOT NULL,
    nhanXet VARCHAR(500) NOT NULL DEFAULT '',
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich),
    CHECK (soSao BETWEEN 1 AND 5)
) ENGINE=InnoDB;
