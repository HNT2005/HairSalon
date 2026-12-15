<?php /** @var App\Models\NguoiDung $me */ ?>
<div class="card" style="max-width:480px;margin:10px auto">
  <h1>Tài khoản</h1>
  <p><b><?= e($me->hoTen) ?></b> · <?= e($me->soDienThoai) ?> · <?= (int)$me->diemTichLuy ?> điểm tích lũy</p>
  <form method="post" action="<?= url('/tai-khoan') ?>"><?= csrf_field() ?>
    <div class="field"><label for="em">Email nhận xác nhận &amp; nhắc lịch</label><input id="em" type="email" name="email" value="<?= e(old('email', $me->email)) ?>" placeholder="ban@example.com">
      <div class="hint">Để trống nếu chỉ muốn nhận thông báo trong hệ thống.</div></div>
    <button class="btn brass">Lưu</button>
  </form>
</div>
