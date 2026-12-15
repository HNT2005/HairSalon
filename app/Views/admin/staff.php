<?php /** @var array $staff */ include __DIR__ . '/_nav.php'; $roles = ['LeTan' => 'Lễ tân', 'ThoCatToc' => 'Thợ cắt tóc', 'QuanLy' => 'Quản lý']; ?>
<div class="pagehead"><div><h1>Nhân viên</h1><p class="muted">Hồ sơ, vai trò, tỷ lệ hoa hồng và khóa/mở tài khoản.</p></div></div>
<div class="split">
<div class="card"><div class="tablewrap"><table>
  <thead><tr><th>Họ tên</th><th>Vai trò</th><th class="num">Hoa hồng</th><th>Trạng thái</th><th></th></tr></thead><tbody>
  <?php foreach ($staff as $s): ?>
    <tr><td><b><?= e($s->hoTen) ?></b><div class="muted small"><?= e($s->soDienThoai) ?> · <?= e($s->chuyenMon) ?></div></td>
      <td><?= e($roles[$s->vaiTro] ?? $s->vaiTro) ?></td><td class="num"><?= rtrim(rtrim(number_format((float)$s->tyLeHoaHong, 2), '0'), '.') ?>%</td>
      <td><?= $s->isLocked() ? badge('Tạm khóa', 'bad') : badge('Hoạt động', 'ok') ?></td>
      <td><div class="actions">
        <details class="edit"><summary>Sửa</summary>
          <form method="post" action="<?= url('/quan-ly/nhan-vien') ?>"><?= csrf_field() ?><input type="hidden" name="maND" value="<?= (int)$s->maND ?>">
            <div class="field"><input type="text" name="hoTen" value="<?= e($s->hoTen) ?>" required aria-label="Họ tên"></div>
            <div class="field"><input type="tel" name="soDienThoai" value="<?= e($s->soDienThoai) ?>" required aria-label="SĐT"></div>
            <div class="field"><select name="vaiTro" aria-label="Vai trò"><?php foreach ($roles as $k => $v): ?><option value="<?= $k ?>" <?= $s->vaiTro === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
            <div class="field"><input type="text" name="chuyenMon" value="<?= e($s->chuyenMon) ?>" placeholder="Chuyên môn" aria-label="Chuyên môn"></div>
            <div class="field"><input type="number" name="tyLeHoaHong" value="<?= e($s->tyLeHoaHong) ?>" min="0" max="100" step="0.5" aria-label="% hoa hồng"></div>
            <button class="btn sm">Lưu</button></form></details>
        <form method="post" action="<?= url('/quan-ly/nhan-vien/' . (int)$s->maND . '/khoa') ?>"><?= csrf_field() ?><button class="btn ghost sm"><?= $s->isLocked() ? 'Mở khóa' : 'Khóa' ?></button></form>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<aside class="card"><h3>Thêm nhân viên</h3>
  <form method="post" action="<?= url('/quan-ly/nhan-vien') ?>"><?= csrf_field() ?>
    <div class="field"><label>Họ tên</label><input type="text" name="hoTen" value="<?= e(old('hoTen')) ?>" required></div>
    <div class="field"><label>Số điện thoại (đăng nhập)</label><input type="tel" name="soDienThoai" value="<?= e(old('soDienThoai')) ?>" required></div>
    <div class="field"><label>Mật khẩu ban đầu</label><input type="password" name="matKhau" minlength="6" required></div>
    <div class="field"><label>Vai trò</label><select name="vaiTro"><?php foreach ($roles as $k => $v): ?><option value="<?= $k ?>" <?= old('vaiTro', 'ThoCatToc') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Chuyên môn</label><input type="text" name="chuyenMon" value="<?= e(old('chuyenMon')) ?>"></div>
    <div class="field"><label>Hoa hồng (% doanh thu dịch vụ)</label><input type="number" name="tyLeHoaHong" value="<?= e(old('tyLeHoaHong', 30)) ?>" min="0" max="100" step="0.5"></div>
    <button class="btn brass">Thêm nhân viên</button></form></aside>
</div>
