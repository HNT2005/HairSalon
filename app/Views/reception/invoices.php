<?php /** @var array $pending @var array $paid */ ?>
<div class="pagehead"><div><h1>Hóa đơn</h1></div></div>
<div class="card"><h3>Chờ thanh toán</h3>
<?php if (!$pending): ?><p class="muted">Không có hóa đơn nào đang chờ.</p><?php else: ?>
<div class="tablewrap"><table><thead><tr><th>Mã</th><th>Khách</th><th>Thợ</th><th class="num">Tạm tính</th><th></th></tr></thead><tbody>
<?php foreach ($pending as $h): ?><tr><td>#<?= (int)$h->maHD ?></td><td><?= e($h->tenKhach) ?> <span class="muted small"><?= e($h->sdtKhach) ?></span></td><td><?= e($h->tenTho) ?></td><td class="num"><?= money($h->tongTien) ?></td><td class="right"><a class="btn brass sm" href="<?= url('/le-tan/hoa-don/' . (int)$h->maHD) ?>">Thanh toán</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<div class="card"><h3>Đã thanh toán hôm nay</h3>
<?php if (!$paid): ?><p class="muted">Chưa có.</p><?php else: ?>
<div class="tablewrap"><table><thead><tr><th>Mã</th><th>Giờ</th><th>Khách</th><th class="num">Tổng</th><th></th></tr></thead><tbody>
<?php foreach ($paid as $h): ?><tr><td>#<?= (int)$h->maHD ?></td><td><?= fmt_time($h->ngayLap) ?></td><td><?= e($h->tenKhach) ?></td><td class="num"><?= money($h->tongTien) ?></td><td class="right"><a class="btn ghost sm" href="<?= url('/le-tan/hoa-don/' . (int)$h->maHD) ?>">Xem / in</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
