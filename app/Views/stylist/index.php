<?php /** @var array $list @var string $date @var array $names */ ?>
<div class="pagehead"><div><h1>Lịch làm việc</h1><p class="muted">Ngày <?= fmt_date($date) ?> · <?= count($list) ?> lịch hẹn</p></div>
  <form method="get" class="inline no-print"><div class="field"><input type="date" name="ngay" value="<?= e($date) ?>" aria-label="Ngày"></div><button class="btn sm">Xem</button></form></div>
<?php if (!$list): ?><div class="empty">Không có lịch hẹn nào trong ngày này.</div><?php endif; ?>
<div class="timeline">
<?php foreach ($list as $l): ?>
  <div class="appt">
    <div class="time"><?= fmt_time($l->batDau) ?><div class="small muted" style="font-family:var(--font);font-weight:400">→ <?= fmt_time($l->ketThuc) ?></div></div>
    <div><b><?= e($l->tenKhach) ?></b> <?= badge($l->nhan(), $l->mau()) ?>
      <div class="muted small"><?= e($names[(int)$l->maLich] ?? '') ?></div>
      <?php if ($l->ghiChuKhach): ?><div class="small" style="margin-top:4px">📝 <?= e(mb_strimwidth(str_replace("\n", ' · ', $l->ghiChuKhach), 0, 120, '…')) ?></div><?php endif; ?></div>
    <div><a class="btn <?= in_array($l->trangThai, ['DaDen', 'DangThucHien']) ? 'brass' : 'ghost' ?> sm" href="<?= url('/tho/lich/' . (int)$l->maLich) ?>"><?= $l->trangThai === 'DaDen' ? 'Bắt đầu' : ($l->trangThai === 'DangThucHien' ? 'Tiếp tục' : 'Mở') ?></a></div>
  </div>
<?php endforeach; ?>
</div>
