<?php /** @var array $products */ include __DIR__ . '/_nav.php'; ?>
<div class="pagehead"><div><h1>Kho sản phẩm</h1><p class="muted">Nhập, xuất, kiểm kê. Không cho xuất vượt số tồn.</p></div></div>
<div class="split">
<div class="card"><div class="tablewrap"><table>
  <thead><tr><th>Sản phẩm</th><th class="num">Giá bán</th><th class="num">Tồn</th><th>Nhập / xuất</th><th>Kiểm kê</th></tr></thead><tbody>
  <?php foreach ($products as $p): ?>
    <tr><td><?= e($p->tenSP) ?></td><td class="num"><?= money($p->giaBan) ?></td>
      <td class="num"><b><?= (int)$p->soLuongTon ?></b> <?= (int)$p->soLuongTon <= 5 ? badge('Sắp hết', (int)$p->soLuongTon === 0 ? 'bad' : 'warn') : '' ?></td>
      <td><form method="post" action="<?= url('/quan-ly/kho/' . (int)$p->maSP . '/nhap-xuat') ?>" class="inline"><?= csrf_field() ?>
        <div class="field" style="width:70px"><input type="number" name="soLuong" min="1" value="1" aria-label="Số lượng"></div>
        <button class="btn sm" name="loai" value="nhap">Nhập</button><button class="btn ghost sm" name="loai" value="xuat">Xuất</button></form></td>
      <td><form method="post" action="<?= url('/quan-ly/kho/' . (int)$p->maSP . '/kiem-ke') ?>" class="inline"><?= csrf_field() ?>
        <div class="field" style="width:70px"><input type="number" name="thucTe" min="0" value="<?= (int)$p->soLuongTon ?>" aria-label="Thực tế"></div><button class="btn ghost sm">Chốt</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<aside class="card"><h3>Thêm sản phẩm</h3>
  <form method="post" action="<?= url('/quan-ly/kho') ?>"><?= csrf_field() ?>
    <div class="field"><label>Tên sản phẩm</label><input type="text" name="tenSP" value="<?= e(old('tenSP')) ?>" required></div>
    <div class="row"><div class="field"><label>Giá bán</label><input type="number" name="giaBan" min="0" step="1000" value="<?= e(old('giaBan')) ?>" required></div><div class="field"><label>Số lượng đầu</label><input type="number" name="soLuong" min="0" value="<?= e(old('soLuong', 0)) ?>"></div></div>
    <button class="btn brass">Thêm</button></form></aside>
</div>
