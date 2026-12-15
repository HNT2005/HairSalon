<?php /** @var array $list */ ?>
<div class="pagehead"><div><h1>Thông báo</h1><p class="muted">Xác nhận, đổi/hủy và nhắc lịch hẹn. Các thông báo này cũng được gửi qua email nếu bạn đã khai báo.</p></div>
  <a class="btn ghost" href="<?= url('/tai-khoan') ?>">Email nhận thông báo</a></div>
<?php if (!$list): ?><div class="empty">Chưa có thông báo nào.</div><?php endif; ?>
<div class="timeline">
<?php foreach ($list as $t): ?>
  <div class="card" style="padding:14px 18px;<?= $t->daDoc ? '' : 'border-left:4px solid var(--brass)' ?>">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><b><?= e($t->tieuDe) ?></b> <span class="muted small"><?= fmt_dt($t->thoiGianGui) ?></span></div>
    <div><?= e($t->noiDung) ?></div>
  </div>
<?php endforeach; ?>
</div>
