/* Đặt lịch: nạp khung giờ trống qua AJAX (≤ 2 giây theo yêu cầu phi chức năng). */
(function () {
  var form = document.getElementById('booking-form');
  if (!form) return;
  var slotsBox = document.getElementById('slots');
  var gio = document.getElementById('gio');
  var submit = document.getElementById('submit-btn');
  var summary = document.getElementById('summary');
  var url = form.dataset.slotsUrl;
  var exclude = form.dataset.exclude || '';
  var fixedServices = form.dataset.services || '';   // đổi lịch: giữ nguyên dịch vụ
  var fixedStylist = form.dataset.stylist || '';     // đổi lịch: giữ nguyên thợ
  var services = Array.prototype.slice.call(form.querySelectorAll('input[name="dichVu[]"]'));
  var stylist = form.querySelector('[name="maTho"]');
  var date = form.querySelector('[name="ngay"]');
  var seq = 0;

  function money(n) { return n.toLocaleString('vi-VN') + 'đ'; }
  function selected() { return services.filter(function (c) { return c.checked; }); }
  function setStep(n) {
    document.querySelectorAll('.step').forEach(function (s, i) { s.classList.toggle('on', i < n); });
  }

  function updateSummary() {
    if (!summary || !services.length) return;
    var sel = selected(), price = 0, mins = 0;
    sel.forEach(function (c) { price += +c.dataset.price; mins += +c.dataset.min; });
    summary.hidden = !sel.length;
    summary.querySelector('[data-total]').textContent = money(price);
    summary.querySelector('[data-mins]').textContent = mins + ' phút';
  }

  function msg(text, cls) { slotsBox.innerHTML = '<span class="muted ' + (cls || '') + '">' + text + '</span>'; }

  function load() {
    gio.value = ''; submit.disabled = true;
    var ids = fixedServices || selected().map(function (c) { return c.value; }).join(',');
    var tho = fixedStylist || (stylist ? stylist.value : '0');
    if (!ids) { msg('Hãy chọn ít nhất một dịch vụ.'); setStep(1); return; }
    if (!date.value) { msg('Hãy chọn ngày.'); setStep(2); return; }
    setStep(3);
    msg('Đang tìm khung giờ trống…');
    var mine = ++seq;
    var q = '?dv=' + encodeURIComponent(ids) + '&tho=' + encodeURIComponent(tho) + '&ngay=' + encodeURIComponent(date.value) + '&loaiTru=' + encodeURIComponent(exclude);
    fetch(url + q, { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (mine !== seq) return;
        if (d.error) { msg(d.error, 'err'); return; }
        if (!d.slots.length) { msg('Hết giờ trống trong ngày này. Hãy chọn ngày hoặc thợ khác.'); return; }
        slotsBox.innerHTML = '';
        d.slots.forEach(function (s) {
          var b = document.createElement('button');
          b.type = 'button'; b.className = 'slot'; b.textContent = s.gio;
          if (tho === '0' && s.tho.length) b.title = 'Còn ' + s.tho.length + ' thợ trống';
          b.addEventListener('click', function () {
            slotsBox.querySelectorAll('.slot').forEach(function (x) { x.classList.remove('sel'); });
            b.classList.add('sel'); gio.value = s.gio; submit.disabled = false; setStep(4);
          });
          slotsBox.appendChild(b);
        });
      })
      .catch(function () { msg('Không tải được khung giờ. Vui lòng thử lại.', 'err'); });
  }

  services.forEach(function (c) { c.addEventListener('change', function () { updateSummary(); load(); }); });
  if (stylist) stylist.addEventListener('change', load);
  date.addEventListener('change', load);
  updateSummary(); load();
})();
