<?php /** @var array $shifts @var array $stylists @var string $from @var string $to */ include __DIR__ . '/_nav.php'; ?>
<div class="pagehead"><div><h1>Ca làm của thợ</h1><p class="muted">Khách chỉ đặt được giờ nằm trong ca làm của thợ.</p></div></div>
<div class="split">
<div class="card">
  <form method="get" class="inline" style="margin-bottom:12px"><div class="field"><label>Từ</label><input type="date" name="tu" value="<?= e($from) ?>"></div><div class="field"><label>Đến</label><input type="date" name="den" value="<?= e($to) ?>"></div><button class="btn sm">Xem</button></form>
  <?php if (!$shifts): ?><div class="empty">Không có ca nào trong khoảng này.</div><?php else: ?>
  <div class="tablewrap"><table><thead><tr><th>Ngày</th><th>Thợ</th><th>Ca</th><th></th></tr></thead><tbody>
    <?php foreach ($shifts as $c): ?><tr><td><?= fmt_date($c->ngay) ?></td><td><?= e($c->tenTho) ?></td><td><?= fmt_time($c->gioBatDau) ?> – <?= fmt_time($c->gioKetThuc) ?></td>
      <td class="right"><form method="post" action="<?= url('/quan-ly/ca-lam/' . (int)$c->maCa . '/xoa') ?>" onsubmit="return confirm('Xóa ca này?')"><?= csrf_field() ?><button class="btn danger sm">Xóa</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div>
<aside>
  <div class="card"><h3>Thêm ca</h3>
    <form method="post" action="<?= url('/quan-ly/ca-lam') ?>"><?= csrf_field() ?>
      <div class="field"><label>Thợ</label><select name="maTho" required><?php foreach ($stylists as $t): ?><option value="<?= (int)$t->maND ?>"><?= e($t->hoTen) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Ngày</label><input type="date" name="ngay" value="<?= e(old('ngay', date('Y-m-d'))) ?>" required></div>
      <div class="row"><div class="field"><label>Từ</label><input type="time" name="gioBatDau" value="<?= e(old('gioBatDau', '09:00')) ?>" required></div><div class="field"><label>Đến</label><input type="time" name="gioKetThuc" value="<?= e(old('gioKetThuc', '20:00')) ?>" required></div></div>
      <button class="btn brass">Thêm ca</button></form></div>
  <div class="card"><h3>Xếp ca nhanh</h3><p class="muted small">Tạo ca 09:00–20:00 cho mọi thợ (bỏ qua ngày đã có ca).</p>
    <form method="post" action="<?= url('/quan-ly/ca-lam/tu-dong') ?>" class="inline"><?= csrf_field() ?><div class="field" style="width:90px"><input type="number" name="soNgay" value="7" min="1" max="30" aria-label="Số ngày"></div><span class="muted small">ngày tới</span><button class="btn ghost sm">Tạo ca</button></form></div>
</aside>
</div>
