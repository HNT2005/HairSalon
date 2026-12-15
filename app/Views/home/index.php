<section class="hero">
  <h1>Cắt tóc gọn gàng, đặt lịch trong 4 bước.</h1>
  <p>Chọn dịch vụ, chọn thợ, chọn giờ trống — không còn xếp hàng chờ hay gọi điện nhiều lần.</p>
  <div class="actions">
    <a class="btn brass lg" href="<?= url('/dat-lich') ?>">Đặt lịch ngay</a>
    <a class="btn ghost lg" style="color:#fff;border-color:#ffffff66" href="#bang-gia">Xem bảng giá</a>
  </div>
</section>

<section id="bang-gia" style="margin-bottom:36px">
  <div class="pagehead"><div><h2>Bảng giá dịch vụ</h2><p class="muted">Giá minh bạch, thời lượng rõ ràng.</p></div></div>
  <div class="grid g4">
    <?php foreach ($services as $s): ?>
      <div class="card svc-card">
        <h3><?= e($s->tenDV) ?></h3>
        <div class="price"><?= money($s->gia) ?></div>
        <div class="meta"><?= (int)$s->thoiLuong ?> phút</div>
        <div style="margin-top:10px"><a class="btn ghost sm" href="<?= url('/dat-lich?dv[]=' . (int)$s->maDV) ?>">Đặt dịch vụ này</a></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$services): ?><div class="empty">Chưa có dịch vụ nào.</div><?php endif; ?>
  </div>
</section>

<section>
  <div class="pagehead"><div><h2>Đội ngũ thợ</h2><p class="muted">Chọn đúng người bạn tin tưởng khi đặt lịch.</p></div></div>
  <div class="grid g3">
    <?php foreach ($stylists as $t): $r = $ratings[(int)$t->maND] ?? null; ?>
      <div class="card">
        <h3><?= e($t->hoTen) ?></h3>
        <p class="muted" style="margin:0 0 8px"><?= e($t->chuyenMon) ?></p>
        <?php if ($r): ?><span class="stars"><?= str_repeat('★', (int)round($r['avg'])) . str_repeat('☆', 5 - (int)round($r['avg'])) ?></span> <span class="small muted"><?= $r['avg'] ?> (<?= $r['n'] ?> đánh giá)</span>
        <?php else: ?><span class="small muted">Chưa có đánh giá</span><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
