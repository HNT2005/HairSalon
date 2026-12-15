<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$items = ['/quan-ly' => 'Tổng quan', '/quan-ly/dich-vu' => 'Dịch vụ', '/quan-ly/nhan-vien' => 'Nhân viên', '/quan-ly/ca-lam' => 'Ca làm', '/quan-ly/kho' => 'Kho', '/quan-ly/khuyen-mai' => 'Khuyến mãi', '/quan-ly/thong-ke' => 'Thống kê', '/quan-ly/thong-bao' => 'Thông báo'];
?>
<nav class="sidebar-nav no-print"><?php foreach ($items as $p => $l): ?><a href="<?= url($p) ?>" class="<?= rtrim($path, '/') === rtrim(url($p), '/') ? 'active' : '' ?>"><?= e($l) ?></a><?php endforeach; ?></nav>
