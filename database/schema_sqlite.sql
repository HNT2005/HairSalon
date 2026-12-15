-- Lược đồ SQLite (chỉ để chạy thử nhanh, tự sinh từ schema.sql)

DROP TABLE IF EXISTS DanhGia;
DROP TABLE IF EXISTS ThongBao;
DROP TABLE IF EXISTS ThanhToan;
DROP TABLE IF EXISTS ChiTietHoaDon;
DROP TABLE IF EXISTS HoaDon;
DROP TABLE IF EXISTS KhuyenMai;
DROP TABLE IF EXISTS SanPham;
DROP TABLE IF EXISTS ChiTietLichHen;
DROP TABLE IF EXISTS LichHen;
DROP TABLE IF EXISTS DichVu;
DROP TABLE IF EXISTS CaLamViec;
DROP TABLE IF EXISTS NhanVien;
DROP TABLE IF EXISTS KhachHang;
DROP TABLE IF EXISTS NguoiDung;

CREATE TABLE NguoiDung (
    maND INTEGER PRIMARY KEY AUTOINCREMENT,
    hoTen        TEXT NOT NULL,
    soDienThoai  TEXT  NOT NULL UNIQUE,
    email        TEXT NULL,                          -- nhận xác nhận/nhắc lịch qua Email
    matKhauHash  TEXT NOT NULL,
    trangThai    TEXT  NOT NULL DEFAULT 'HoatDong',   -- HoatDong | TamKhoa
    soLanSai     INT          NOT NULL DEFAULT 0
);

CREATE TABLE KhachHang (
    maND          INT PRIMARY KEY,
    diemTichLuy   INT NOT NULL DEFAULT 0,
    ghiChuSoThich TEXT,
    FOREIGN KEY (maND) REFERENCES NguoiDung(maND) ON DELETE CASCADE
);

CREATE TABLE NhanVien (
    maND        INT PRIMARY KEY,
    vaiTro      TEXT NOT NULL,                        -- LeTan | ThoCatToc | QuanLy
    ngayVaoLam  TEXT NOT NULL,
    chuyenMon   TEXT NOT NULL DEFAULT '',
    tyLeHoaHong REAL NOT NULL DEFAULT 0,             -- % trên doanh thu dịch vụ
    FOREIGN KEY (maND) REFERENCES NguoiDung(maND) ON DELETE CASCADE
);

CREATE TABLE CaLamViec (
    maCa INTEGER PRIMARY KEY AUTOINCREMENT,
    maTho      INT NOT NULL,
    ngay       TEXT NOT NULL,
    gioBatDau  TEXT NOT NULL,
    gioKetThuc TEXT NOT NULL,
    FOREIGN KEY (maTho) REFERENCES NhanVien(maND)
);

CREATE TABLE DichVu (
    maDV INTEGER PRIMARY KEY AUTOINCREMENT,
    tenDV     TEXT NOT NULL,
    gia       INT NOT NULL,
    thoiLuong INT NOT NULL,                                  -- phút
    trangThai TEXT NOT NULL DEFAULT 'HoatDong'        -- HoatDong | Ngung
);

CREATE TABLE LichHen (
    maLich INTEGER PRIMARY KEY AUTOINCREMENT,
    maKH      INT NOT NULL,
    maTho     INT NOT NULL,
    batDau    TEXT NOT NULL,
    ketThuc   TEXT NOT NULL,
    trangThai TEXT NOT NULL DEFAULT 'DaXacNhan',      -- DaXacNhan|DaDen|DangThucHien|HoanThanh|DaHuy|VangMat
    ghiChu    TEXT,                                          -- ghi chú của thợ khi hoàn thành (bổ sung)
    FOREIGN KEY (maKH)  REFERENCES KhachHang(maND),
    FOREIGN KEY (maTho) REFERENCES NhanVien(maND)
);

CREATE TABLE ChiTietLichHen (
    maLich INT NOT NULL,
    maDV   INT NOT NULL,
    donGia INT NOT NULL,
    ghiChu TEXT NOT NULL DEFAULT '',
    PRIMARY KEY (maLich, maDV),
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich) ON DELETE CASCADE,
    FOREIGN KEY (maDV)   REFERENCES DichVu(maDV)
);

CREATE TABLE SanPham (
    maSP INTEGER PRIMARY KEY AUTOINCREMENT,
    tenSP      TEXT NOT NULL,
    giaBan     INT NOT NULL,
    soLuongTon INT NOT NULL DEFAULT 0
);

CREATE TABLE KhuyenMai (
    maKM         TEXT PRIMARY KEY,
    phanTramGiam INT  NOT NULL,
    ngayBatDau   TEXT NOT NULL,
    ngayKetThuc  TEXT NOT NULL
);

CREATE TABLE HoaDon (
    maHD INTEGER PRIMARY KEY AUTOINCREMENT,
    maLich    INT NOT NULL UNIQUE,
    maKM      TEXT NULL,
    ngayLap   TEXT NOT NULL,
    giamGia   INT NOT NULL DEFAULT 0,
    tongTien  INT NOT NULL DEFAULT 0,
    trangThai TEXT NOT NULL DEFAULT 'ChoThanhToan',   -- ChoThanhToan | DaThanhToan
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich),
    FOREIGN KEY (maKM)   REFERENCES KhuyenMai(maKM)
);

CREATE TABLE ChiTietHoaDon (
    maCT INTEGER PRIMARY KEY AUTOINCREMENT,
    maHD    INT NOT NULL,
    maDV    INT NULL,
    maSP    INT NULL,
    soLuong INT NOT NULL DEFAULT 1,
    donGia  INT NOT NULL,
    FOREIGN KEY (maHD) REFERENCES HoaDon(maHD) ON DELETE CASCADE,
    FOREIGN KEY (maDV) REFERENCES DichVu(maDV),
    FOREIGN KEY (maSP) REFERENCES SanPham(maSP),
    CHECK ((maDV IS NULL) <> (maSP IS NULL))                 -- mỗi dòng đúng một dịch vụ hoặc một sản phẩm
);

CREATE TABLE ThanhToan (
    maTT INTEGER PRIMARY KEY AUTOINCREMENT,
    maHD       INT NOT NULL,
    soTien     INT NOT NULL,
    phuongThuc TEXT NOT NULL,                         -- TienMat|ChuyenKhoan|The|ViDienTu
    thoiGian   TEXT NOT NULL,
    ketQua     TEXT NOT NULL,                         -- ThanhCong | ThatBai
    FOREIGN KEY (maHD) REFERENCES HoaDon(maHD)
);

CREATE TABLE ThongBao (
    maTB INTEGER PRIMARY KEY AUTOINCREMENT,
    maLich      INT NOT NULL,
    kenh        TEXT NOT NULL DEFAULT 'HeThong',      -- HeThong (thông báo trong hệ thống) | Email
    tieuDe      TEXT NOT NULL DEFAULT '',
    noiDung     TEXT NOT NULL,
    thoiGianGui TEXT NOT NULL,
    trangThai   TEXT NOT NULL,                        -- ChoGui | DaGui | ThatBai
    daDoc       INTEGER NOT NULL DEFAULT 0,                  -- chỉ dùng cho kênh HeThong
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich)
);

CREATE TABLE DanhGia (
    maDG INTEGER PRIMARY KEY AUTOINCREMENT,
    maLich INT NOT NULL UNIQUE,
    soSao  INT NOT NULL,
    nhanXet TEXT NOT NULL DEFAULT '',
    FOREIGN KEY (maLich) REFERENCES LichHen(maLich),
    CHECK (soSao BETWEEN 1 AND 5)
);
