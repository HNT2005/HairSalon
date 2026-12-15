<?php /** @var App\Models\HoaDon $h @var array $lines @var array $payments @var array $products @var array $methods */
$paid = $h->daThanhToan();
$sub = array_sum(array_map(fn($c) => $c->soLuong * $c->donGia, $lines));
?>
<div class="pagehead"><div><h1>Hóa đơn #<?= (int)$h->maHD ?> <?= badge($h->nhan(), $paid ? 'ok' : 'warn') ?></h1>
  <p class="muted"><?= e($h->tenKhach) ?> (<?= e($h->sdtKhach) ?>) · Thợ <?= e($h->tenTho) ?> · Lịch <?= fmt_dt($h->batDau) ?></p></div>
  <div class="actions no-print"><a class="btn ghost" href="<?= url('/le-tan/hoa-don') ?>">← Danh sách</a><?php if ($paid): ?><button class="btn" onclick="window.print()">In hóa đơn</button><?php endif; ?></div></div>

<div class="split">
<div>
  <div class="card">
    <div class="tablewrap"><table>
      <thead><tr><th>Nội dung</th><th class="num">SL</th><th class="num">Đơn giá</th><th class="num">Thành tiền</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lines as $c): ?>
        <tr><td><?= e($c->tenDV ?? $c->tenSP) ?> <?= $c->maSP ? badge('Sản phẩm', 'info') : '' ?></td><td class="num"><?= (int)$c->soLuong ?></td><td class="num"><?= money($c->donGia) ?></td><td class="num"><?= money($c->soLuong * $c->donGia) ?></td>
          <td class="right no-print"><?php if (!$paid && $c->maSP): ?><form method="post" action="<?= url('/le-tan/hoa-don/' . (int)$h->maHD . '/xoa-dong') ?>"><?= csrf_field() ?><input type="hidden" name="maCT" value="<?= (int)$c->maCT ?>"><button class="btn danger sm">Bỏ</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr><td colspan="3" class="right muted">Tạm tính</td><td class="num"><?= money($sub) ?></td><td></td></tr>
        <tr><td colspan="3" class="right muted">Giảm giá <?= $h->maKM ? '(' . e($h->maKM) . ')' : '' ?></td><td class="num">− <?= money($h->giamGia) ?></td><td></td></tr>
        <tr><td colspan="3" class="right"><b>Tổng thanh toán</b></td><td class="num"><b class="price"><?= money($h->tongTien) ?></b></td><td></td></tr>
      </tfoot>
    </table></div>
  </div>

  <?php if ($payments): ?>
  <div class="card"><h3>Lịch sử giao dịch</h3>
    <?php foreach ($payments as $p): ?>
      <div class="small" style="padding:4px 0"><?= fmt_dt($p->thoiGian) ?> · <?= e($methods[$p->phuongThuc] ?? $p->phuongThuc) ?> · <?= money($p->soTien) ?> · <?= $p->ketQua === 'ThanhCong' ? badge('Thành công', 'ok') : badge('Thất bại', 'bad') ?></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php if (!$paid): ?>
<aside class="no-print">
  <div class="card"><h3>Mua kèm sản phẩm</h3>
    <form method="post" action="<?= url('/le-tan/hoa-don/' . (int)$h->maHD . '/san-pham') ?>">
      <?= csrf_field() ?>
      <div class="field"><select name="maSP" required><option value="">— Chọn sản phẩm —</option>
        <?php foreach ($products as $p): ?><option value="<?= (int)$p->maSP ?>" <?= $p->soLuongTon < 1 ? 'disabled' : '' ?>><?= e($p->tenSP) ?> · <?= money($p->giaBan) ?> (tồn <?= (int)$p->soLuongTon ?>)</option><?php endforeach; ?></select></div>
      <div class="inline"><div class="field" style="width:90px"><input type="number" name="soLuong" value="1" min="1" aria-label="Số lượng"></div><button class="btn sm">Thêm</button></div>
    </form></div>

  <div class="card"><h3>Mã khuyến mãi</h3>
    <form method="post" action="<?= url('/le-tan/hoa-don/' . (int)$h->maHD . '/khuyen-mai') ?>" class="inline">
      <?= csrf_field() ?>
      <div class="field" style="flex:1"><input type="text" name="maKM" placeholder="VD: GIAM10" value="<?= e($h->maKM) ?>" style="text-transform:uppercase"></div>
      <button class="btn sm">Áp dụng</button>
      <?php if ($h->maKM): ?><button class="btn ghost sm" name="xoa" value="1">Bỏ mã</button><?php endif; ?>
    </form></div>

  <div class="card"><h3>Thu tiền</h3>
    <form method="post" action="<?= url('/le-tan/hoa-don/' . (int)$h->maHD . '/thanh-toan') ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="pt">Phương thức</label><select id="pt" name="phuongThuc"><?php foreach ($methods as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="mgd">Mã giao dịch (không dùng cho tiền mặt)</label><input id="mgd" type="text" name="maGiaoDich" placeholder="Nhập mã từ cổng thanh toán">
        <div class="hint">Cổng giả lập: để trống hoặc nhập <code>FAIL</code> để mô phỏng giao dịch lỗi.</div></div>
      <button class="btn brass lg" style="width:100%">Thanh toán <?= money($h->tongTien) ?></button>
    </form></div>
</aside>
<?php endif; ?>
</div>
