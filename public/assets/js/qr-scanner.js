/**
 * Pemindai QR lokasi gym memakai kamera perangkat.
 *
 * Alur: buka kamera → baca frame → jsQR mendeteksi kode → isi input
 * → submit form presensi. Kalau kamera tidak tersedia atau izin ditolak,
 * user tetap bisa mengetik kode secara manual.
 */
(function () {
  'use strict';

  var modal = document.getElementById('modalScan');
  if (!modal) return;

  var form = modal.querySelector('[data-scan-form]');
  var input = modal.querySelector('#token');
  var wrap = modal.querySelector('[data-scanner]');
  var video = modal.querySelector('[data-scanner-video]');
  var hint = modal.querySelector('[data-scanner-hint]');
  var errorBox = modal.querySelector('[data-scanner-error]');
  var startBtn = modal.querySelector('[data-scanner-start]');

  var stream = null;
  var raf = null;
  var canvas = document.createElement('canvas');
  var ctx = canvas.getContext('2d', { willReadFrequently: true });
  var running = false;

  function showError(message) {
    if (!errorBox) return;
    errorBox.textContent = message;
    errorBox.hidden = false;
  }

  function clearError() {
    if (!errorBox) return;
    errorBox.hidden = true;
    errorBox.textContent = '';
  }

  function stop() {
    running = false;

    if (raf) {
      cancelAnimationFrame(raf);
      raf = null;
    }

    if (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
    }

    if (video) {
      video.pause();
      video.srcObject = null;
    }

    if (wrap) wrap.hidden = true;
  }

  function submitCode(code) {
    if (!code) return;

    stop();
    input.value = code;

    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.submit();
    }
  }

  function tick() {
    if (!running) return;

    if (video.readyState === video.HAVE_ENOUGH_DATA) {
      var w = video.videoWidth;
      var h = video.videoHeight;

      if (w && h) {
        canvas.width = w;
        canvas.height = h;
        ctx.drawImage(video, 0, 0, w, h);

        var data = ctx.getImageData(0, 0, w, h);

        if (window.jsQR) {
          var found = window.jsQR(data.data, w, h, { inversionAttempts: 'dontInvert' });

          if (found && found.data) {
            if (hint) hint.textContent = 'QR terbaca: ' + found.data;
            submitCode(found.data.trim());
            return;
          }
        }
      }
    }

    raf = requestAnimationFrame(tick);
  }

  function start() {
    clearError();

    if (!window.jsQR) {
      showError('Pustaka pemindai QR belum termuat. Ketik kode di bawah secara manual.');
      return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showError('Perangkat ini tidak mendukung kamera. Ketik kode di bawah secara manual.');
      return;
    }

    if (wrap) wrap.hidden = false;
    if (hint) hint.textContent = 'Mengarahkan kamera…';

    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false })
      .then(function (s) {
        stream = s;
        video.srcObject = s;
        video.setAttribute('playsinline', 'true');
        return video.play();
      })
      .then(function () {
        running = true;
        if (hint) hint.textContent = 'Arahkan ke QR di pintu masuk…';
        tick();
      })
      .catch(function (err) {
        var msg = 'Tidak bisa membuka kamera.';

        if (err && err.name === 'NotAllowedError') {
          msg = 'Izin kamera ditolak. Aktifkan izin kamera di browser, atau ketik kode manual.';
        } else if (err && err.name === 'NotFoundError') {
          msg = 'Kamera tidak ditemukan. Ketik kode di bawah secara manual.';
        }

        showError(msg);
        stop();
      });
  }

  if (startBtn) {
    startBtn.addEventListener('click', start);
  }

  // Hentikan kamera saat modal ditutup.
  modal.querySelectorAll('[data-modal-close]').forEach(function (btn) {
    btn.addEventListener('click', stop);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') stop();
  });

  // Kalau modal dibuka lagi, jangan biarkan kamera menyala otomatis.
  document.querySelectorAll('[data-modal-open="modalScan"]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      clearError();
      if (wrap) wrap.hidden = true;
    });
  });
})();
