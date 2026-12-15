<?php /** @var array $list */ include __DIR__ . '/_nav.php'; ?>
<div class="pagehead"><div><h1>Khuyến mãi</h1><p class="muted">Mã giảm giá theo phần trăm, áp dụng ở bước thanh toán.</p></div></div>
<div class="split">
<div class="card"><div class="tablewrap"><table>
  <thead><tr><th>Mã</th><th class="num">Giảm</th><th>Thời hạn</th><th>Trạng thái</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $k): $on = $k->hieuLuc(); $future = $k->ngayBatDau > date('Y-m-d'); ?>
    <tr class="<?= $on ? '' : 'dim' ?>"><td><b><?= e($k->maKM) ?></b></td><td class="num"><?= (int)$k->phanTramGiam ?>%</td><td><?= fmt_date($k->ngayBatDau) ?> – <?= fmt_date($k->ngayKetThuc) ?></td>
      <td><?= $on ? badge('Đang chạy', 'ok') : ($future ? badge('Sắp tới', 'info') : badge('Hết hạn', 'muted')) ?></td>
      <td><div class="actions">
        <details class="edit"><summary>Sửa</summary>
          <form method="post" action="<?= url('/quan-ly/khuyen-mai') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="suaMa" value="<?= e($k->maKM) ?>">
            <div class="field" style="width:80px"><input type="number" name="phanTram" value="<?= (int)$k->phanTramGiam ?>" min="1" max="100" aria-label="%"></div>
            <div class="field"><input type="date" name="tuNgay" value="<?= e($k->ngayBatDau) ?>" aria-label="Từ"></div>
            <div class="field"><input type="date" name="denNgay" value="<?= e($k->ngayKetThuc) ?>" aria-label="Đến"></div>
            <button class="btn sm">Lưu</button></form></details>
        <?php if ($on || $future): ?><form method="post" action="<?= url('/quan-ly/khuyen-mai/ket-thuc') ?>" onsubmit="return confirm('Kết thúc sớm chương trình này?')"><?= csrf_field() ?><input type="hidden" name="maKM" value="<?= e($k->maKM) ?>"><button class="btn danger sm">Kết thúc sớm</button></form><?php endif; ?>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<aside class="card"><h3>Tạo chương trình</h3>
  <form method="post" action="<?= url('/quan-ly/khuyen-mai') ?>"><?= csrf_field() ?>
    <div class="field"><label>Mã (chữ/số, không dấu)</label><input type="text" name="maKM" value="<?= e(old('maKM')) ?>" style="text-transform:uppercase" required></div>
    <div class="field"><label>Mức giảm (%)</label><input type="number" name="phanTram" min="1" max="100" value="<?= e(old('phanTram', 10)) ?>" required></div>
    <div class="row"><div class="field"><label>Từ ngày</label><input type="date" name="tuNgay" value="<?= e(old('tuNgay', date('Y-m-d'))) ?>" required></div><div class="field"><label>Đến ngày</label><input type="date" name="denNgay" value="<?= e(old('denNgay', date('Y-m-d', strtotime('+30 days')))) ?>" required></div></div>
    <button class="btn brass">Tạo mã</button></form></aside>
</div>
