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
