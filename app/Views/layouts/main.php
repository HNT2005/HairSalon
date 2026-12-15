<?php
use App\Core\Session;
$role = $user['role'] ?? null;
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$is = fn(string $p) => str_starts_with($path, url($p)) ? 'active' : '';
$menus = [
    'KhachHang' => [['/dat-lich', 'Đặt lịch'], ['/lich-hen', 'Lịch hẹn & lịch sử'], ['/thong-bao', 'Thông báo' . (($unread ?? 0) > 0 ? ' (' . (int)$unread . ')' : '')], ['/tai-khoan', 'Tài khoản']],
    'LeTan'     => [['/le-tan', 'Lịch hôm nay'], ['/le-tan/dat-ho', 'Đặt lịch hộ'], ['/le-tan/hoa-don', 'Hóa đơn']],
    'ThoCatToc' => [['/tho', 'Lịch làm việc']],
    'QuanLy'    => [['/quan-ly', 'Tổng quan'], ['/quan-ly/dich-vu', 'Dịch vụ'], ['/quan-ly/nhan-vien', 'Nhân viên'], ['/quan-ly/ca-lam', 'Ca làm'], ['/quan-ly/kho', 'Kho'], ['/quan-ly/khuyen-mai', 'Khuyến mãi'], ['/quan-ly/thong-ke', 'Thống kê'], ['/quan-ly/thong-bao', 'Thông báo']],
];
?><!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? config('app.name')) ?> · <?= e(config('app.name')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&family=Bricolage+Grotesque:wght@700;800&display=swap&subset=vietnamese" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<header class="topbar">
  <div class="wrap">
    <a class="brand" href="<?= url('/') ?>"><i class="logo" aria-hidden="true"></i>Báo Hair</a>
    <nav class="nav">
      <a href="<?= url('/') ?>" class="<?= $path === url('/') || $path === rtrim(url('/'), '/') ? 'active' : '' ?>">Trang chủ</a>
      <?php foreach ($menus[$role] ?? [] as [$p, $label]): ?>
        <a href="<?= url($p) ?>" class="<?= $is($p) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="who">
      <?php if ($user): ?>
        <span><?= e($user['name']) ?> · <span class="role"><?= e(role_label($user['role'])) ?></span></span>
        <form method="post" action="<?= url('/dang-xuat') ?>"><?= csrf_field() ?><button class="linkbtn">Đăng xuất</button></form>
      <?php else: ?>
        <a class="linkbtn" href="<?= url('/dang-nhap') ?>">Đăng nhập</a>
        <a class="btn brass sm" href="<?= url('/dang-ky') ?>">Đăng ký</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main>
  <div class="wrap">
    <?php foreach (Session::pullFlash() as [$type, $msg]): ?>
      <div class="flash <?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </div>
</main>
<footer><div class="wrap">© <?= date('Y') ?> <?= e(config('app.name')) ?> · Bài tập lớn Phân tích &amp; Thiết kế hướng đối tượng · Trường Đại học Mỏ – Địa chất</div></footer>
</body>
</html>
