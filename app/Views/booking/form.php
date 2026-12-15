<?php
/** @var array $services @var array $stylists @var string $action @var array $preselect @var bool $walkIn */
$maxDate = date('Y-m-d', strtotime('+' . config('rules.booking_days_ahead') . ' days'));
$oldDv = array_map('intval', (array)old('dichVu', $preselect));
?>
<div class="pagehead"><div><h1><?= e($title) ?></h1><p class="muted">Hoàn tất trong 4 bước. Hệ thống tự kiểm tra để không trùng lịch thợ.</p></div></div>
<div class="steps no-print">
  <div class="step on"><i>1</i> Dịch vụ</div><div class="step"><i>2</i> Thợ &amp; ngày</div>
  <div class="step"><i>3</i> Giờ trống</div><div class="step"><i>4</i> Xác nhận</div>
</div>
<form id="booking-form" method="post" action="<?= url($action) ?>" data-slots-url="<?= url('/khung-gio') ?>">
  <?= csrf_field() ?>
  <?php if ($walkIn): ?>
  <div class="card">
    <h3>Khách hàng</h3>
    <div class="row">
      <div class="field"><label for="sdt">Số điện thoại</label><input id="sdt" type="tel" name="soDienThoai" value="<?= e(old('soDienThoai')) ?>" required placeholder="09xxxxxxxx"></div>
      <div class="field"><label for="ten">Họ tên <span class="muted">(bắt buộc nếu là khách mới)</span></label><input id="ten" type="text" name="hoTen" value="<?= e(old('hoTen')) ?>"></div>
      <div class="field"><label for="em">Email <span class="muted">(để gửi xác nhận, không bắt buộc)</span></label><input id="em" type="email" name="email" value="<?= e(old('email')) ?>"></div>
    </div>
    <div class="hint">Khách chưa có tài khoản sẽ được tạo tự động (mật khẩu tạm = số điện thoại).</div>
  </div>
  <?php endif; ?>

  <div class="card">
    <h3>1. Chọn dịch vụ</h3>
    <div class="svc-list">
      <?php foreach ($services as $s): ?>
        <label class="svc-opt">
          <input type="checkbox" name="dichVu[]" value="<?= (int)$s->maDV ?>" data-price="<?= (int)$s->gia ?>" data-min="<?= (int)$s->thoiLuong ?>" <?= in_array((int)$s->maDV, $oldDv, true) ? 'checked' : '' ?>>
          <span><b><?= e($s->tenDV) ?></b><span class="muted small"><?= money($s->gia) ?> · <?= (int)$s->thoiLuong ?> phút</span></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h3>2. Chọn thợ và ngày</h3>
    <div class="row">
      <div class="field"><label for="tho">Thợ cắt tóc</label>
        <select id="tho" name="maTho">
          <option value="0">Thợ nào còn trống cũng được</option>
          <?php foreach ($stylists as $t): ?><option value="<?= (int)$t->maND ?>" <?= (int)old('maTho') === (int)$t->maND ? 'selected' : '' ?>><?= e($t->hoTen) ?> — <?= e($t->chuyenMon) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="ngay">Ngày</label><input id="ngay" type="date" name="ngay" min="<?= date('Y-m-d') ?>" max="<?= $maxDate ?>" value="<?= e(old('ngay', date('Y-m-d'))) ?>" required></div>
    </div>
  </div>

  <div class="card">
    <h3>3. Chọn giờ</h3>
    <div id="slots" class="slots" aria-live="polite"></div>
    <input type="hidden" name="gio" id="gio">
  </div>

  <div class="card">
    <h3>4. Xác nhận</h3>
    <div id="summary" class="summary" hidden>
      Tổng tạm tính: <b data-total></b> · Thời lượng: <b data-mins style="font-size:1rem"></b>
    </div>
    <p class="muted small">Bạn có thể đổi hoặc hủy lịch miễn phí trước giờ hẹn ít nhất <?= (int)config('rules.change_min_minutes') ?> phút. Xác nhận và nhắc lịch được gửi qua email và thông báo trong hệ thống.</p>
    <button id="submit-btn" class="btn brass lg" disabled>Xác nhận đặt lịch</button>
  </div>
</form>
<script src="<?= asset('js/booking.js') ?>"></script>
