<div class="card" style="max-width:460px;margin:20px auto">
  <h1>Đăng ký tài khoản</h1>
  <form method="post" action="<?= url('/dang-ky') ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="n">Họ tên</label><input id="n" type="text" name="hoTen" value="<?= e(old('hoTen')) ?>" required></div>
    <div class="field"><label for="p">Số điện thoại</label><input id="p" type="tel" name="soDienThoai" value="<?= e(old('soDienThoai')) ?>" inputmode="numeric" placeholder="09xxxxxxxx" required>
      <div class="hint">Dùng để đăng nhập.</div></div>
    <div class="field"><label for="em">Email</label><input id="em" type="email" name="email" value="<?= e(old('email')) ?>" placeholder="ban@example.com" required>
      <div class="hint">Nhận xác nhận và nhắc lịch hẹn qua email (và ngay trong hệ thống).</div></div>
    <div class="row">
      <div class="field"><label for="m">Mật khẩu</label><input id="m" type="password" name="matKhau" minlength="6" autocomplete="new-password" required></div>
      <div class="field"><label for="m2">Nhập lại mật khẩu</label><input id="m2" type="password" name="nhapLai" autocomplete="new-password" required></div>
    </div>
    <button class="btn brass" style="width:100%">Tạo tài khoản</button>
  </form>
  <p class="muted small" style="margin-top:14px">Đã có tài khoản? <a href="<?= url('/dang-nhap') ?>">Đăng nhập</a></p>
</div>
