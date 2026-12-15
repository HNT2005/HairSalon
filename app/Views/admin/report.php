<?php /** @var ?array $r @var string $from @var string $to */ include __DIR__ . '/_nav.php'; ?>
<div class="pagehead"><div><h1>Thống kê</h1><p class="muted">Doanh thu, hoa hồng theo thợ và dịch vụ phổ biến (chỉ tính hóa đơn đã thanh toán).</p></div>
  <form method="get" class="inline no-print"><div class="field"><label>Từ</label><input type="date" name="tu" value="<?= e($from) ?>"></div><div class="field"><label>Đến</label><input type="date" name="den" value="<?= e($to) ?>"></div><button class="btn">Xem báo cáo</button><button type="button" class="btn ghost" onclick="window.print()">In</button></form></div>
<?php if ($r === null): ?>
<?php elseif ($r['empty']): ?><div class="empty">Không có dữ liệu trong kỳ <?= fmt_date($from) ?> – <?= fmt_date($to) ?>.</div>
<?php else: $max = max(1, ...array_map(fn($d) => (int)$d['doanhThu'], $r['byDay'])); $maxP = max(1, ...array_map(fn($p) => (int)$p['soLan'], $r['popular'])); ?>
<div class="grid g4" style="margin-bottom:20px">
  <div class="stat"><b><?= money($r['totals']['doanhThu']) ?></b><span>Doanh thu</span></div>
  <div class="stat"><b><?= (int)$r['totals']['soHD'] ?></b><span>Số hóa đơn</span></div>
  <div class="stat"><b><?= money($r['tongHoaHong']) ?></b><span>Tổng hoa hồng</span></div>
  <div class="stat"><b><?= money((int)$r['totals']['doanhThu'] / max(1, (int)$r['totals']['soHD'])) ?></b><span>Trung bình / hóa đơn</span></div>
</div>
<div class="card"><h3>Doanh thu theo ngày</h3>
  <?php foreach ($r['byDay'] as $d): ?><div style="display:grid;grid-template-columns:90px 1fr 110px;gap:10px;align-items:center;margin:6px 0"><span class="small"><?= fmt_date($d['ngay']) ?></span><div class="bar"><i style="width:<?= round($d['doanhThu'] / $max * 100) ?>%"></i></div><span class="num right"><?= money($d['doanhThu']) ?></span></div><?php endforeach; ?></div>
<div class="grid g2" style="margin-top:16px">
  <div class="card"><h3>Hoa hồng theo thợ</h3><div class="tablewrap"><table><thead><tr><th>Thợ</th><th class="num">HĐ</th><th class="num">DT dịch vụ</th><th class="num">%</th><th class="num">Hoa hồng</th></tr></thead><tbody>
    <?php foreach ($r['stylists'] as $s): ?><tr><td><?= e($s['hoTen']) ?></td><td class="num"><?= (int)$s['soHD'] ?></td><td class="num"><?= money($s['doanhThuDV']) ?></td><td class="num"><?= rtrim(rtrim(number_format((float)$s['tyLeHoaHong'], 2), '0'), '.') ?></td><td class="num"><b><?= money($s['hoaHong']) ?></b></td></tr><?php endforeach; ?></tbody></table></div></div>
  <div class="card"><h3>Dịch vụ phổ biến</h3>
    <?php foreach ($r['popular'] as $p): ?><div style="margin:8px 0"><div style="display:flex;justify-content:space-between"><span><?= e($p['tenDV']) ?></span><span><b><?= (int)$p['soLan'] ?></b> lần · <?= money($p['doanhThu']) ?></span></div><div class="bar"><i style="width:<?= round($p['soLan'] / $maxP * 100) ?>%"></i></div></div><?php endforeach; ?></div>
</div>
<?php endif; ?>
