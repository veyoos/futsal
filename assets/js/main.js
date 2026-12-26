// جام کارگری فوتسال گهرزمین — رفتارهای رابط کاربری
document.addEventListener('DOMContentLoaded', function () {
  // پیش‌نمایش آپلود عکس
  document.querySelectorAll('[data-preview-for]').forEach(function (input) {
    input.addEventListener('change', function () {
      var target = document.getElementById(input.dataset.previewFor);
      if (target && input.files && input.files[0]) {
        target.src = URL.createObjectURL(input.files[0]);
        target.style.display = 'block';
      }
    });
  });

  // تأیید حذف‌ها
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      if (!window.confirm(el.dataset.confirm)) ev.preventDefault();
    });
  });

  // دوربین / سلفی
  var video = document.getElementById('camVideo');
  var canvas = document.getElementById('camCanvas');
  var startBtn = document.getElementById('camStart');
  var shotBtn = document.getElementById('camShot');
  var hidden = document.getElementById('photoData');
  var preview = document.getElementById('camPreview');
  var stream = null;

  async function startCamera() {
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
        audio: false
      });
      video.srcObject = stream;
      video.style.display = 'block';
      shotBtn.disabled = false;
      startBtn.disabled = true;
    } catch (e) {
      alert('دسترسی به دوربین امکان‌پذیر نیست. لطفاً اجازه دوربین را بدهید یا عکس را آپلود کنید.');
    }
  }

  function takeShot() {
    if (!video.videoWidth) return;
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    var ctx = canvas.getContext('2d');
    // آینه‌ای کردن تصویر سلفی
    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    var dataUrl = canvas.toDataURL('image/jpeg', 0.9);
    hidden.value = dataUrl;
    preview.src = dataUrl;
    preview.style.display = 'block';
    if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    video.style.display = 'none';
    startBtn.disabled = false;
    shotBtn.disabled = true;
  }

  if (startBtn && video && canvas) {
    startBtn.addEventListener('click', startCamera);
    shotBtn.addEventListener('click', takeShot);
  }

  // افزودن ردیف رویداد مسابقه (گل / کارت)
  var addBtn = document.getElementById('addEvent');
  var eventsWrap = document.getElementById('eventsWrap');
  if (addBtn && eventsWrap) {
    addBtn.addEventListener('click', function () {
      var row = document.querySelector('.event-row.template, .event-row:not(.template)') ;
      var clone = eventsWrap.querySelector('.event-row').cloneNode(true);
      clone.querySelectorAll('input').forEach(function (i) { if (i.type !== 'hidden') i.value = ''; });
      clone.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; });
      eventsWrap.appendChild(clone);
    });
  }
});

// ---------- پاپ‌آپ اطلاعات کامل تیم ----------
document.addEventListener('DOMContentLoaded', function () {
  var modal = document.getElementById('teamModal');
  var content = document.getElementById('teamModalContent');
  var closeBtn = document.getElementById('teamModalClose');
  if (!modal || !content) return;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function fa(n) {
    return String(n).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; });
  }

  function renderTeam(d) {
    if (!d || d.error) {
      content.innerHTML = '<p class="center" style="color:var(--danger)">اطلاعات تیم یافت نشد.</p>';
      return;
    }
    var html = '';
    html += '<div class="modal-head">';
    html += '<img src="' + esc(d.logo) + '" alt="">';
    html += '<div><h3 style="margin:0 0 4px">' + esc(d.name) + '</h3>';
    html += '<span class="badge blue">گروه: ' + esc(d.group) + '</span> ';
    html += '<span class="badge gray">' + esc(d.org) + '</span></div></div>';
    html += '<dl class="kv" style="margin:14px 0">';
    html += '<dt>نام گروه</dt><dd>' + esc(d.group) + '</dd>';
    html += '<dt>نام تیم</dt><dd>' + esc(d.name) + '</dd>';
    html += '<dt>نام سرمربی</dt><dd>' + esc(d.coach) + '</dd>';
    html += '<dt>نام سرپرست</dt><dd>' + esc(d.manager) + '</dd>';
    html += '</dl>';
    html += '<h4>بازیکنان تیم</h4>';
    if (!d.players || !d.players.length) {
      html += '<p class="muted">بازیکنی برای این تیم ثبت نشده است.</p>';
    } else {
      html += '<div class="table-wrap"><table class="tbl" style="min-width:0">';
      html += '<thead><tr><th>عکس</th><th style="text-align:right">نام بازیکن</th><th>پست</th><th>شماره پیراهن</th><th>گل</th><th>کارت زرد</th><th>کارت قرمز</th></tr></thead><tbody>';
      d.players.forEach(function (p) {
        html += '<tr>';
        html += '<td><img class="squad-photo" src="' + esc(p.photo) + '" alt=""></td>';
        html += '<td style="text-align:right"><b>' + esc(p.name) + '</b>' + (p.pending ? ' <span class="badge orange">در انتظار تأیید بازیکن</span>' : '') + '</td>';
        html += '<td>' + esc(p.position) + '</td>';
        html += '<td>' + (p.jersey ? fa(p.jersey) : '—') + '</td>';
        html += '<td><b>' + fa(p.goals) + '</b></td>';
        html += '<td><span class="yc-dot"></span>' + fa(p.yellow) + '</td>';
        html += '<td><span class="rc-dot"></span>' + fa(p.red) + '</td>';
        html += '</tr>';
      });
      html += '</tbody></table></div>';
    }
    content.innerHTML = html;
  }

  function openTeam(id) {
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    content.innerHTML = '<p class="center muted">در حال بارگذاری اطلاعات تیم...</p>';
    var url = (window.TEAM_INFO_URL || '') + '?id=' + encodeURIComponent(id);
    fetch(url)
      .then(function (r) { return r.json(); })
      .then(renderTeam)
      .catch(function () {
        content.innerHTML = '<p class="center" style="color:var(--danger)">خطا در دریافت اطلاعات تیم. دوباره تلاش کنید.</p>';
      });
  }

  function closeTeam() {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  document.addEventListener('click', function (ev) {
    var link = ev.target.closest ? ev.target.closest('.team-name-link') : null;
    if (link) {
      ev.preventDefault();
      openTeam(link.dataset.teamId);
    }
  });
  if (closeBtn) closeBtn.addEventListener('click', closeTeam);
  modal.addEventListener('click', function (ev) { if (ev.target === modal) closeTeam(); });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && modal.classList.contains('open')) closeTeam();
  });
});
