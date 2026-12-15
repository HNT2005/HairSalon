<?php /** @var App\Models\LichHen $l @var array $details @var array $services */
$total = array_sum(array_map(fn($c) => $c->donGia, $details));
$have = array_map(fn($c) => (int)$c->maDV, $details);
?>
<div class="pagehead"><div><h1>Lịch hẹn #<?= (int)$l->maLich ?> <?= badge($l->nhan(), $l->mau()) ?></h1>
  <p class="muted"><?= fmt_dt($l->batDau) ?> → <?= fmt_time($l->ketThuc) ?></p></div><a class="btn ghost" href="<?= url('/tho?ngay=' . date('Y-m-d', strtotime($l->batDau))) ?>">← Lịch làm việc</a></div>
<div class="split">
<div>
  <div class="card"><h3>Khách hàng</h3>
    <p><b><?= e($l->tenKhach) ?></b> · <?= e($l->sdtKhach) ?></p>
    <?php if ($l->ghiChuKhach): ?><div class="note"><?= e($l->ghiChuKhach) ?></div><?php else: ?><p class="muted small">Chưa có ghi chú sở thích.</p><?php endif; ?>
  </div>
  <div class="card"><h3>Dịch vụ</h3>
    <div class="tablewrap"><table><tbody>
      <?php foreach ($details as $c): ?><tr><td><?= e($c->tenDV) ?></td><td class="num"><?= (int)$c->thoiLuong ?> phút</td><td class="num"><?= money($c->donGia) ?></td></tr><?php endforeach; ?>
      <tr><td colspan="2" class="right"><b>Tạm tính</b></td><td class="num"><b><?= money($total) ?></b></td></tr>
    </tbody></table></div>
    <?php if ($l->trangThai === 'DangThucHien'): ?>
    <form method="post" action="<?= url('/tho/lich/' . (int)$l->maLich . '/them-dich-vu') ?>" class="inline" style="margin-top:12px">
      <?= csrf_field() ?>
      <div class="field" style="flex:1"><label for="dv">Khách dùng thêm dịch vụ</label><select id="dv" name="maDV" required><option value="">— Chọn —</option>
        <?php foreach ($services as $s): if (in_array((int)$s->maDV, $have, true)) continue; ?><option value="<?= (int)$s->maDV ?>"><?= e($s->tenDV) ?> · <?= money($s->gia) ?> · <?= (int)$s->thoiLuong ?>′</option><?php endforeach; ?></select></div>
      <button class="btn ghost sm">Thêm</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<aside>
  <div class="card">
    <h3>Tiến độ</h3>
    <?php if ($l->trangThai === 'DaXacNhan'): ?><p class="muted">Chờ khách đến quầy lễ tân check-in.</p>
    <?php elseif ($l->trangThai === 'DaDen'): ?>
      <form method="post" action="<?= url('/tho/lich/' . (int)$l->maLich . '/bat-dau') ?>"><?= csrf_field() ?><button class="btn brass lg" style="width:100%">Bắt đầu</button></form>
    <?php elseif ($l->trangThai === 'DangThucHien'): ?>
      <form method="post" action="<?= url('/tho/lich/' . (int)$l->maLich . '/hoan-thanh') ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="gc">Ghi chú về khách (kiểu tóc, sở thích…)</label><textarea id="gc" name="ghiChu" rows="4" placeholder="VD: Fade 2 bên, để dài phần mái"></textarea></div>
        <button class="btn brass lg" style="width:100%">Hoàn thành &amp; tạo hóa đơn</button>
      </form>
    <?php elseif ($l->trangThai === 'HoanThanh'): ?>
      <p>Đã hoàn thành.</p><?php if ($l->ghiChu): ?><div class="note"><?= e($l->ghiChu) ?></div><?php endif; ?>
    <?php else: ?><p class="muted"><?= e($l->nhan()) ?></p><?php endif; ?>
  </div>
</aside>
</div>
