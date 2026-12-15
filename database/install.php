<?php
/**
 * Cài đặt CSDL:   php database/install.php [--seed] [--sqlite]
 *  --seed    nạp dữ liệu mẫu (tài khoản, dịch vụ, sản phẩm, ca làm 14 ngày tới)
 *  --sqlite  dùng SQLite thay MySQL (chỉ để chạy thử nhanh, không cần cài MySQL)
 * Với MySQL: có thể import database/schema.sql bằng phpMyAdmin rồi chỉ chạy:  php database/install.php --seed --no-schema
 */
// Chạy được cả bằng dòng lệnh lẫn trình duyệt (chỉ trên máy local):
//   http://localhost/hairsalon/database/install.php?confirm=yes&seed=1          (tạo bảng + dữ liệu mẫu)
//   http://localhost/hairsalon/database/install.php?confirm=yes&seed=1&no-schema=1  (đã import schema.sql, chỉ nạp dữ liệu mẫu)
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit("Chỉ cho phép chạy từ máy local.\n"); }
    if (($_GET['confirm'] ?? '') !== 'yes') {
        exit("CẢNH BÁO: lệnh này XÓA và tạo lại toàn bộ bảng.\nThêm ?confirm=yes&seed=1 vào đường dẫn để chạy.\nNếu đã import schema.sql bằng phpMyAdmin, dùng ?confirm=yes&seed=1&no-schema=1\n");
    }
    $argv = ['install.php'];
    foreach (['seed', 'sqlite', 'no-schema'] as $f) if (!empty($_GET[$f])) $argv[] = '--' . $f;
}
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
require APP_PATH . '/Core/helpers.php';
spl_autoload_register(function ($c) {
    if (strpos($c, 'App\\') === 0 && is_file($f = APP_PATH . '/' . str_replace('\\', '/', substr($c, 4)) . '.php')) require $f;
});
$_SERVER['SCRIPT_NAME'] = '/index.php';

$args = $argv;
if (in_array('--sqlite', $args, true)) putenv('HAIRSALON_DB_DRIVER=sqlite'); // phải đặt trước khi đọc config
date_default_timezone_set(config('app.timezone'));
$driver = getenv('HAIRSALON_DB_DRIVER') ?: config('db.driver');

if (!in_array('--no-schema', $args, true)) {
    $file = __DIR__ . '/' . ($driver === 'sqlite' ? 'schema_sqlite.sql' : 'schema.sql');
    if ($driver === 'mysql') {
        // Tạo CSDL nếu chưa có rồi kết nối vào
        $c = config('db');
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } else {
        if (!is_dir(ROOT_PATH . '/storage')) mkdir(ROOT_PATH . '/storage', 0775, true);
        $pdo = new PDO('sqlite:' . config('db.sqlite'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
    $sql = file_get_contents($file);
    foreach (array_filter(array_map('trim', preg_split('/;\s*\n/', $sql))) as $stmt) {
        $clean = trim(preg_replace('/^--.*$/m', '', $stmt));
        if ($clean !== '') $pdo->exec($clean);
    }
    echo "Đã tạo lược đồ ($driver).\n";
}

if (in_array('--seed', $args, true)) {
    $db = App\Core\Database::get();
    $db->transaction(function () use ($db) {
        $hash = fn($p) => password_hash($p, PASSWORD_DEFAULT);
        $user = function ($name, $phone, $pass, $email = null) use ($db, $hash) {
            return $db->insert("INSERT INTO NguoiDung (hoTen, soDienThoai, email, matKhauHash, trangThai, soLanSai) VALUES (?,?,?,?,'HoatDong',0)", [$name, $phone, $email, $hash($pass)]);
        };
        $staff = function ($name, $phone, $pass, $role, $spec, $rate) use ($db, $user) {
            $id = $user($name, $phone, $pass);
            $db->exec('INSERT INTO NhanVien (maND, vaiTro, ngayVaoLam, chuyenMon, tyLeHoaHong) VALUES (?,?,?,?,?)', [$id, $role, '2025-01-01', $spec, $rate]);
            return $id;
        };
        $staff('Nguyễn Văn Quản', '0900000001', 'admin123', 'QuanLy', 'Chủ tiệm', 0);
        $staff('Trần Thu Lễ', '0900000002', 'letan123', 'LeTan', 'Lễ tân – thu ngân', 0);
        $tho = [
            $staff('Lê Minh Khoa', '0900000011', 'tho12345', 'ThoCatToc', 'Cắt nam, fade, tạo kiểu', 30),
            $staff('Phạm Quốc Bảo', '0900000012', 'tho12345', 'ThoCatToc', 'Uốn, nhuộm, tẩy', 35),
            $staff('Hoàng Gia Huy', '0900000013', 'tho12345', 'ThoCatToc', 'Cạo mặt, gội dưỡng sinh', 30),
        ];
        foreach ([['Đỗ Thị Mai', '0911111111', 'mai@example.com'], ['Vũ Hải Nam', '0922222222', null]] as [$n, $p, $em]) {
            $id = $user($n, $p, 'khach123', $em);
            $db->exec("INSERT INTO KhachHang (maND, diemTichLuy, ghiChuSoThich) VALUES (?,0,'')", [$id]);
        }
        $db->exec("UPDATE KhachHang SET ghiChuSoThich = 'Thích tóc undercut, không dùng sáp bóng.' WHERE maND = (SELECT maND FROM NguoiDung WHERE soDienThoai = '0922222222')");

        foreach ([
            ['Cắt tóc nam', 80000, 30], ['Cắt tóc nữ', 150000, 45], ['Gội đầu dưỡng sinh', 60000, 30],
            ['Cạo mặt', 40000, 15], ['Uốn tóc', 450000, 90], ['Nhuộm tóc', 400000, 90],
            ['Tẩy tóc', 300000, 60], ['Combo cắt + gội', 120000, 60],
        ] as [$n, $g, $t]) $db->exec("INSERT INTO DichVu (tenDV, gia, thoiLuong, trangThai) VALUES (?,?,?,'HoatDong')", [$n, $g, $t]);

        foreach ([['Sáp vuốt tóc', 150000, 20], ['Dầu gội thảo dược', 180000, 15], ['Thuốc nhuộm (hộp)', 120000, 30], ['Xịt dưỡng tóc', 95000, 3]] as [$n, $g, $q])
            $db->exec('INSERT INTO SanPham (tenSP, giaBan, soLuongTon) VALUES (?,?,?)', [$n, $g, $q]);

        $db->exec('INSERT INTO KhuyenMai (maKM, phanTramGiam, ngayBatDau, ngayKetThuc) VALUES (?,?,?,?)', ['GIAM10', 10, date('Y-m-d', strtotime('-7 days')), date('Y-m-d', strtotime('+90 days'))]);
        $db->exec('INSERT INTO KhuyenMai (maKM, phanTramGiam, ngayBatDau, ngayKetThuc) VALUES (?,?,?,?)', ['HETHAN', 20, '2024-01-01', '2024-01-31']);

        foreach ($tho as $t) {
            for ($i = 0; $i < 14; $i++) {
                $db->exec('INSERT INTO CaLamViec (maTho, ngay, gioBatDau, gioKetThuc) VALUES (?,?,?,?)', [$t, date('Y-m-d', strtotime("+$i days")), '09:00:00', '20:00:00']);
            }
        }
    });
    echo "Đã nạp dữ liệu mẫu.\n";
    echo "Tài khoản dùng thử (số điện thoại / mật khẩu):\n";
    echo "  Quản lý : 0900000001 / admin123\n  Lễ tân  : 0900000002 / letan123\n  Thợ     : 0900000011 / tho12345 (cũng 0900000012, 0900000013)\n  Khách   : 0911111111 / khach123\n";
}
