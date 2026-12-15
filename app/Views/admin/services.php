<?php /** @var array $services */ include __DIR__ . '/_nav.php'; ?>
<div class="pagehead"><div><h1>Quản lý dịch vụ</h1><p class="muted">Dịch vụ ngừng cung cấp sẽ bị ẩn khỏi màn hình đặt lịch.</p></div></div>
<div class="split">
<div class="card"><div class="tablewrap"><table>
  <thead><tr><th>Dịch vụ</th><th class="num">Giá</th><th class="num">Phút</th><th>Trạng thái</th><th></th></tr></thead><tbody>
  <?php foreach ($services as $s): $on = $s->trangThai === 'HoatDong'; ?>
    <tr class="<?= $on ? '' : 'dim' ?>"><td><?= e($s->tenDV) ?></td><td class="num"><?= money($s->gia) ?></td><td class="num"><?= (int)$s->thoiLuong ?></td><td><?= $on ? badge('Đang bán', 'ok') : badge('Ngừng', 'muted') ?></td>
      <td><div class="actions">
        <details class="edit"><summary>Sửa</summary>
          <form method="post" action="<?= url('/quan-ly/dich-vu') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="maDV" value="<?= (int)$s->maDV ?>">
            <div class="field"><input type="text" name="tenDV" value="<?= e($s->tenDV) ?>" required aria-label="Tên"></div>
            <div class="field" style="width:110px"><input type="number" name="gia" value="<?= (int)$s->gia ?>" min="1000" step="1000" aria-label="Giá"></div>
            <div class="field" style="width:80px"><input type="number" name="thoiLuong" value="<?= (int)$s->thoiLuong ?>" min="5" aria-label="Phút"></div>
            <button class="btn sm">Lưu</button></form></details>
        <form method="post" action="<?= url('/quan-ly/dich-vu/' . (int)$s->maDV . '/trang-thai') ?>"><?= csrf_field() ?><button class="btn ghost sm"><?= $on ? 'Ngừng' : 'Bán lại' ?></button></form>
      </div></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<aside class="card"><h3>Thêm dịch vụ</h3>
  <form method="post" action="<?= url('/quan-ly/dich-vu') ?>"><?= csrf_field() ?>
    <div class="field"><label>Tên dịch vụ</label><input type="text" name="tenDV" value="<?= e(old('tenDV')) ?>" required></div>
    <div class="row"><div class="field"><label>Giá (đ)</label><input type="number" name="gia" value="<?= e(old('gia')) ?>" min="1000" step="1000" required></div>
    <div class="field"><label>Thời lượng (phút)</label><input type="number" name="thoiLuong" value="<?= e(old('thoiLuong', 30)) ?>" min="5" required></div></div>
    <button class="btn brass">Thêm dịch vụ</button></form></aside>
</div>
