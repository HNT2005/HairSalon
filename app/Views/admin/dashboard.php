<?php /** @var array $r @var array $low */ include __DIR__ . '/_nav.php'; ?>
<div class="pagehead"><div><h1>Tổng quan tháng <?= date('m/Y') ?></h1><p class="muted">Tính trên hóa đơn đã thanh toán từ đầu tháng đến nay.</p></div></div>
<div class="grid g4" style="margin-bottom:20px">
  <div class="stat"><b><?= money($r['totals']['doanhThu']) ?></b><span>Doanh thu</span></div>
  <div class="stat"><b><?= (int)$r['totals']['soHD'] ?></b><span>Hóa đơn</span></div>
  <div class="stat"><b><?= money($r['tongHoaHong']) ?></b><span>Hoa hồng thợ</span></div>
  <div class="stat"><b><?= money($r['totals']['giamGia']) ?></b><span>Đã giảm giá</span></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Dịch vụ phổ biến</h3>
    <?php if (!$r['popular']): ?><p class="muted">Chưa có dữ liệu trong kỳ.</p><?php endif; ?>
    <?php $max = max(1, ...array_map(fn($p) => (int)$p['soLan'], $r['popular'] ?: [['soLan' => 1]])); foreach (array_slice($r['popular'], 0, 5) as $p): ?>
      <div style="margin:8px 0"><div style="display:flex;justify-content:space-between"><span><?= e($p['tenDV']) ?></span><b><?= (int)$p['soLan'] ?></b></div><div class="bar"><i style="width:<?= round($p['soLan'] / $max * 100) ?>%"></i></div></div>
    <?php endforeach; ?></div>
  <div class="card"><h3>Sản phẩm sắp hết (≤ 5)</h3>
    <?php if (!$low): ?><p class="muted">Tồn kho ổn định.</p><?php endif; ?>
    <?php foreach ($low as $p): ?><div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line)"><span><?= e($p->tenSP) ?></span><?= badge('Còn ' . (int)$p->soLuongTon, (int)$p->soLuongTon === 0 ? 'bad' : 'warn') ?></div><?php endforeach; ?>
    <p style="margin-top:12px"><a href="<?= url('/quan-ly/kho') ?>">Quản lý kho →</a></p></div>
</div>
