<div class="card" style="max-width:420px;margin:20px auto">
  <h1>Đăng nhập</h1>
  <form method="post" action="<?= url('/dang-nhap') ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="sdt">Số điện thoại</label><input id="sdt" type="tel" name="soDienThoai" value="<?= e(old('soDienThoai')) ?>" autocomplete="username" required autofocus></div>
    <div class="field"><label for="mk">Mật khẩu</label><input id="mk" type="password" name="matKhau" autocomplete="current-password" required></div>
    <button class="btn brass" style="width:100%">Đăng nhập</button>
  </form>
  <p class="muted small" style="margin-top:14px">Chưa có tài khoản? <a href="<?= url('/dang-ky') ?>">Đăng ký</a>. Sai mật khẩu 5 lần tài khoản sẽ bị tạm khóa.</p>
</div>
