/* Mode demo statis StayEase (GitHub Pages): tampilan saja, tidak ada data yang disimpan. */
(function () {
  'use strict';
  const akar = document.currentScript.dataset.akar || '';
  const peta = window.DEMO_PETA || {};
  const AKUN = {
    'admin@example.com': ['admin123', 'admin/dashboard.html'],
    'andi.pratama@example.com': ['tamu1234', 'tamu/reservasi_saya.html'],
  };

  /* ---------- Banner mode demo ---------- */
  const gaya = document.createElement('style');
  gaya.textContent =
    '.demo-bar{position:fixed;left:50%;bottom:14px;transform:translateX(-50%);z-index:2000;max-width:calc(100% - 24px);' +
    'background:#0f2a4a;color:#fff;border-radius:14px;padding:10px 14px;font-size:.82rem;box-shadow:0 8px 24px rgba(0,0,0,.25);' +
    'display:flex;gap:12px;align-items:center}' +
    '.demo-bar a{color:#ffd28a}.demo-bar code{color:#fff;background:rgba(255,255,255,.12);padding:1px 5px;border-radius:5px}' +
    '.demo-bar button{background:none;border:0;color:#fff;font-size:1.1rem;line-height:1;opacity:.7}' +
    '.demo-toast{position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:2001;background:#fff;color:#0f2a4a;' +
    'border-left:4px solid #f0a020;border-radius:10px;padding:12px 16px;box-shadow:0 8px 24px rgba(0,0,0,.2);font-size:.9rem;max-width:calc(100% - 24px)}';
  document.head.appendChild(gaya);

  if (sessionStorage.getItem('demoBarTutup') !== '1') {
    const bar = document.createElement('div');
    bar.className = 'demo-bar';
    bar.innerHTML =
      '<div><strong>Mode demo</strong> &middot; tampilan statis, data tidak disimpan (data contoh per ' + (window.DEMO_WAKTU || '-') + ').' +
      ' Akun: <code>admin@example.com</code> / <code>admin123</code> &middot; <code>andi.pratama@example.com</code> / <code>tamu1234</code>' +
      ' &middot; <a href="https://github.com/jojoevan/eas-pweb-stayease-app" target="_blank" rel="noopener">Kode sumber</a></div>' +
      '<button type="button" aria-label="Tutup">&times;</button>';
    bar.querySelector('button').addEventListener('click', () => {
      sessionStorage.setItem('demoBarTutup', '1');
      bar.remove();
    });
    document.body.appendChild(bar);
  }

  const toast = (pesan) => {
    document.querySelectorAll('.demo-toast').forEach((t) => t.remove());
    const t = document.createElement('div');
    t.className = 'demo-toast';
    t.innerHTML = pesan;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 4500);
  };
  const tampilTertunda = () => {
    const pesan = sessionStorage.getItem('demoToast');
    if (pesan) {
      sessionStorage.removeItem('demoToast');
      toast(pesan);
    }
  };
  const pergi = (file, pesan) => {
    if (pesan) sessionStorage.setItem('demoToast', pesan);
    location.href = akar + file;
  };
  tampilTertunda();

  /* ---------- Form ---------- */
  const kunci = (php, form) => {
    const pasangan = [];
    new FormData(form).forEach((v, k) => {
      if (typeof v === 'string' && v !== '' && k !== 'csrf') pasangan.push([k, v]);
    });
    pasangan.sort((a, b) => (a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : a[1] < b[1] ? -1 : a[1] > b[1] ? 1 : 0));
    return php + '|' + JSON.stringify(pasangan);
  };

  const tangani = (form) => {
    const php = form.dataset.demoPhp || '';
    const metode = (form.getAttribute('method') || 'get').toLowerCase();

    if (metode === 'get') {
      const file = peta[kunci(php, form)];
      if (file) return pergi(file);
      return pergi(peta[php + '|[]'] || 'index.html',
        'Mode demo: kombinasi pencarian/filter ini tidak ikut dirender, jadi ditampilkan halaman awalnya.');
    }
    if (php === 'login.php') {
      const email = (form.elements.email.value || '').trim().toLowerCase();
      const akun = AKUN[email];
      if (akun && akun[0] === form.elements.password.value) return pergi(akun[1]);
      return toast('Mode demo: masuk dengan akun demo <code>admin@example.com</code> / <code>admin123</code> atau <code>andi.pratama@example.com</code> / <code>tamu1234</code>.');
    }
    if (php === 'daftar.php') {
      return pergi('login.html', 'Mode demo: pendaftaran tidak disimpan. Silakan masuk dengan akun demo tamu.');
    }
    if (php === 'tamu/reservasi.php') {
      return pergi('tamu/reservasi_saya.html', 'Mode demo: reservasi tidak disimpan. Ini contoh daftar reservasi tamu.');
    }
    toast('Mode demo: perubahan tidak disimpan. Jalankan aplikasi di XAMPP untuk mencoba fitur ini sepenuhnya.');
    const modal = form.closest('.modal');
    if (modal && window.bootstrap) bootstrap.Modal.getOrCreateInstance(modal).hide();
  };

  // app.js sudah memasang validasi/konfirmasi lebih dulu; jalankan demo hanya jika form lolos
  document.querySelectorAll('form[data-demo-php]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      if (ev.defaultPrevented) return;
      ev.preventDefault();
      tangani(form);
    });
  });
  // form.submit() (filter otomatis) tidak memicu event submit
  HTMLFormElement.prototype.submit = function () {
    if (this.dataset.demoPhp !== undefined) tangani(this);
  };
})();
