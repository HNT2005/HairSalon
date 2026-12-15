<?php /** @var array $list @var array $names @var array $rated @var int $canChangeUntil */ ?>
<div class="pagehead"><div><h1>Lịch hẹn của tôi</h1><p class="muted">Lịch sắp tới, lịch sử dịch vụ và đánh giá.</p></div>
  <a class="btn brass" href="<?= url('/dat-lich') ?>">+ Đặt lịch mới</a></div>
<?php if (!$list): ?>
  <div class="empty">Bạn chưa có lịch hẹn nào. <a href="<?= url('/dat-lich') ?>">Đặt lịch đầu tiên</a></div>
<?php else: ?>
<div class="timeline">
<?php foreach ($list as $l): $changeable = $l->trangThai === 'DaXacNhan' && strtotime($l->batDau) >= $canChangeUntil; $r = $rated[(int)$l->maLich] ?? null; ?>
  <div class="card" style="padding:16px">
    <div class="actions" style="justify-content:space-between">
      <div>
        <b style="font-family:var(--display);font-size:1.1rem"><?= fmt_dt($l->batDau) ?></b>
        <?= badge($l->nhan(), $l->mau()) ?>
        <div class="muted small">#<?= (int)$l->maLich ?> · Thợ <?= e($l->tenTho) ?> · <?= e($names[(int)$l->maLich] ?? '') ?> · <?= money($l->tongTamTinh) ?></div>
      </div>
      <div class="actions">
        <?php if ($changeable): ?>
          <a class="btn ghost sm" href="<?= url('/lich-hen/' . (int)$l->maLich . '/doi') ?>">Đổi giờ</a>
          <form method="post" action="<?= url('/lich-hen/' . (int)$l->maLich . '/huy') ?>" onsubmit="return confirm('Hủy lịch hẹn này?')"><?= csrf_field() ?><button class="btn danger sm">Hủy lịch</button></form>
        <?php elseif ($l->trangThai === 'DaXacNhan'): ?>
          <span class="small muted">Còn dưới <?= (int)config('rules.change_min_minutes') ?> phút — vui lòng liên hệ lễ tân</span>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($l->trangThai === 'HoanThanh'): ?>
      <hr style="border:0;border-top:1px solid var(--line);margin:12px 0">
      <?php if ($r): ?>
        <span class="stars"><?= str_repeat('★', (int)$r->soSao) . str_repeat('☆', 5 - (int)$r->soSao) ?></span> <span class="small"><?= e($r->nhanXet) ?></span>
      <?php else: ?>
        <form method="post" action="<?= url('/lich-hen/' . (int)$l->maLich . '/danh-gia') ?>" class="inline">
          <?= csrf_field() ?>
          <div class="rate" role="radiogroup" aria-label="Số sao">
            <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="s<?= (int)$l->maLich ?>-<?= $i ?>" name="soSao" value="<?= $i ?>" required><label for="s<?= (int)$l->maLich ?>-<?= $i ?>" title="<?= $i ?> sao">★</label><?php endfor; ?>
          </div>
          <div class="field" style="flex:1;min-width:200px"><input type="text" name="nhanXet" maxlength="400" placeholder="Nhận xét của bạn (không bắt buộc)"></div>
          <button class="btn sm">Gửi đánh giá</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
