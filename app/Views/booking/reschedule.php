<?php /** @var App\Models\LichHen $l @var array $details @var string $action @var string $back */
$ids = implode(',', array_map(fn($c) => (int)$c->maDV, $details));
?>
<div class="pagehead"><div><h1>Đổi lịch hẹn #<?= (int)$l->maLich ?></h1>
  <p class="muted">Hiện tại: <b><?= fmt_dt($l->batDau) ?></b> với thợ <?= e($l->tenTho) ?> — <?= e(implode(', ', array_map(fn($c) => $c->tenDV, $details))) ?></p></div></div>
<form id="booking-form" method="post" action="<?= url($action) ?>" data-slots-url="<?= url('/khung-gio') ?>"
      data-exclude="<?= (int)$l->maLich ?>" data-services="<?= e($ids) ?>" data-stylist="<?= (int)$l->maTho ?>">
  <?= csrf_field() ?>
  <div class="card">
    <h3>Chọn ngày và giờ mới</h3>
    <div class="field" style="max-width:240px"><label for="ngay">Ngày</label>
      <input id="ngay" type="date" name="ngay" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . config('rules.booking_days_ahead') . ' days')) ?>" value="<?= date('Y-m-d', strtotime($l->batDau)) ?>" required></div>
    <div id="slots" class="slots"></div>
    <input type="hidden" name="gio" id="gio">
  </div>
  <div class="actions"><button id="submit-btn" class="btn brass" disabled>Xác nhận đổi lịch</button><a class="btn ghost" href="<?= url($back) ?>">Quay lại</a></div>
</form>
<script src="<?= asset('js/booking.js') ?>"></script>
