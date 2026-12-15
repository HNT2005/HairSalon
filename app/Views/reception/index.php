<?php /** @var array $list @var string $date @var string $phone @var array $names @var array $pending @var App\Services\BookingService $svc */ ?>
<div class="pagehead"><div><h1>Lịch hẹn <?= $phone !== '' ? 'theo số điện thoại' : 'ngày ' . fmt_date($date) ?></h1>
  <p class="muted">Check-in khách, đổi/hủy lịch và theo dõi hóa đơn chờ thanh toán.</p></div>
  <a class="btn brass" href="<?= url('/le-tan/dat-ho') ?>">+ Đặt lịch / khách vãng lai</a></div>

<div class="split">
<div>
  <form method="get" class="card inline no-print" style="margin-bottom:16px">
    <div class="field"><label for="ngay">Ngày</label><input id="ngay" type="date" name="ngay" value="<?= e($date) ?>"></div>
    <div class="field"><label for="sdt">Hoặc tìm theo SĐT (UC05)</label><input id="sdt" type="tel" name="sdt" value="<?= e($phone) ?>" placeholder="09xxxxxxxx"></div>
    <button class="btn">Xem</button>
    <?php if ($phone !== ''): ?><a class="btn ghost" href="<?= url('/le-tan') ?>">Xóa lọc</a><?php endif; ?>
  </form>

  <?php if (!$list): ?><div class="empty">Không có lịch hẹn.</div><?php endif; ?>
  <div class="timeline">
  <?php foreach ($list as $l): $late = $l->trangThai === 'DaXacNhan' && $svc->isLate($l); ?>
    <div class="appt">
      <div class="time"><?= fmt_time($l->batDau) ?><div class="small muted" style="font-family:var(--font);font-weight:400"><?= $phone !== '' ? fmt_date($l->batDau) : '→ ' . fmt_time($l->ketThuc) ?></div></div>
      <div>
        <b><?= e($l->tenKhach) ?></b> <span class="muted small"><?= e($l->sdtKhach) ?></span> <?= badge($l->nhan(), $l->mau()) ?>
        <div class="muted small">Thợ <?= e($l->tenTho) ?> · <?= e($names[(int)$l->maLich] ?? '') ?> · <?= money($l->tongTamTinh) ?></div>
      </div>
      <div class="actions">
        <?php if ($l->trangThai === 'DaXacNhan'): ?>
          <form method="post" action="<?= url('/le-tan/lich/' . (int)$l->maLich . '/den') ?>"><?= csrf_field() ?><button class="btn sm">Check-in</button></form>
          <a class="btn ghost sm" href="<?= url('/le-tan/lich/' . (int)$l->maLich . '/doi') ?>">Đổi giờ</a>
          <form method="post" action="<?= url('/le-tan/lich/' . (int)$l->maLich . '/huy') ?>" onsubmit="return confirm('Hủy lịch hẹn này?')"><?= csrf_field() ?><button class="btn danger sm">Hủy</button></form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
</div>

<aside class="card">
  <h3>Chờ thanh toán (<?= count($pending) ?>)</h3>
  <?php if (!$pending): ?><p class="muted small">Chưa có hóa đơn chờ.</p><?php endif; ?>
  <?php foreach ($pending as $h): ?>
    <div style="display:flex;justify-content:space-between;gap:8px;padding:8px 0;border-bottom:1px solid var(--line)">
      <div><b>#<?= (int)$h->maHD ?></b> <?= e($h->tenKhach) ?><div class="small muted"><?= money($h->tongTien) ?></div></div>
      <a class="btn brass sm" href="<?= url('/le-tan/hoa-don/' . (int)$h->maHD) ?>">Thu tiền</a>
    </div>
  <?php endforeach; ?>
</aside>
</div>
