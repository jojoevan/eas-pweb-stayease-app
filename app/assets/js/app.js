/* StayEase - validasi form dan interaksi halaman (JavaScript tanpa library tambahan) */
(function () {
  'use strict';

  const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

  /* ------------------------------------------------------------
   * 1. Validasi form Bootstrap (.needs-validation)
   *    + aturan tambahan: data-sama-dengan="idInputLain" (konfirmasi password)
   * ---------------------------------------------------------- */
  document.querySelectorAll('form.needs-validation').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      form.querySelectorAll('[data-sama-dengan]').forEach((input) => {
        const asal = document.getElementById(input.dataset.samaDengan);
        input.setCustomValidity(asal && asal.value !== input.value ? 'Password tidak sama.' : '');
      });
      if (!form.checkValidity()) {
        ev.preventDefault();
        ev.stopPropagation();
      }
      form.classList.add('was-validated');
    });

    // Hapus tanda error dari server begitu pengguna mengubah isian
    form.querySelectorAll('.is-invalid').forEach((input) => {
      input.addEventListener('input', () => input.classList.remove('is-invalid'), { once: true });
    });
  });

  /* ------------------------------------------------------------
   * 2. Konfirmasi sebelum aksi penting (hapus, batal, check-out)
   * ---------------------------------------------------------- */
  document.querySelectorAll('form[data-konfirmasi]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      if (!confirm(form.dataset.konfirmasi)) {
        ev.preventDefault();
      }
    });
  });

  /* ------------------------------------------------------------
   * 3. Tampilkan / sembunyikan password
   * ---------------------------------------------------------- */
  document.querySelectorAll('.js-lihat-password').forEach((cek) => {
    cek.addEventListener('change', () => {
      cek.closest('form').querySelectorAll('[data-password]').forEach((input) => {
        input.type = cek.checked ? 'text' : 'password';
      });
    });
  });

  /* ------------------------------------------------------------
   * 4. Form tanggal: check-out minimal 1 hari setelah check-in
   * ---------------------------------------------------------- */
  const tambahHari = (iso, n) => {
    const d = new Date(iso + 'T00:00:00');
    d.setDate(d.getDate() + n);
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  };

  document.querySelectorAll('.js-form-tanggal').forEach((form) => {
    const masuk = form.querySelector('[name=checkin]');
    const keluar = form.querySelector('[name=checkout]');
    const sesuaikan = () => {
      if (!masuk.value) return;
      const minimal = tambahHari(masuk.value, 1);
      keluar.min = minimal;
      if (!keluar.value || keluar.value < minimal) keluar.value = minimal;
    };
    masuk.addEventListener('change', sesuaikan);
    sesuaikan();

    form.addEventListener('submit', (ev) => {
      let pesan = '';
      if (!masuk.value || !keluar.value) pesan = 'Isi tanggal check-in dan check-out.';
      else if (masuk.min && masuk.value < masuk.min) pesan = 'Tanggal check-in tidak boleh sebelum hari ini.';
      else if (keluar.value <= masuk.value) pesan = 'Tanggal check-out harus setelah tanggal check-in.';
      if (pesan) {
        ev.preventDefault();
        alert(pesan);
      }
    });
  });

  /* ------------------------------------------------------------
   * 5. Kirim otomatis saat pilihan filter/urutan berubah
   * ---------------------------------------------------------- */
  document.querySelectorAll('.js-auto-submit select, select.js-auto-submit-el').forEach((sel) => {
    sel.addEventListener('change', () => sel.form.submit());
  });

  /* ------------------------------------------------------------
   * 6. Form reservasi: stepper jumlah kamar + hitung total otomatis
   * ---------------------------------------------------------- */
  const formResv = document.getElementById('formReservasi');
  if (formResv) {
    const malam = Number(formResv.dataset.malam);
    const inputs = formResv.querySelectorAll('.stepper-input');

    const hitung = () => {
      let perMalam = 0;
      let kamar = 0;
      const baris = [];
      inputs.forEach((inp) => {
        const n = Number(inp.value) || 0;
        if (n > 0) {
          const harga = Number(inp.dataset.harga);
          perMalam += n * harga;
          kamar += n;
          baris.push(
            '<div class="d-flex justify-content-between mb-2"><span>' + inp.dataset.nama + ' &times; ' + n +
            ' &times; ' + malam + ' malam</span><span>' + rupiah(n * harga * malam) + '</span></div>'
          );
        }
      });
      document.getElementById('hargaPerMalam').textContent = rupiah(perMalam);
      document.getElementById('rincian').innerHTML = baris.length ? baris.join('') : '<p class="small-muted mb-0">Belum ada kamar dipilih.</p>';
      document.getElementById('labelTotal').textContent = 'Total (' + kamar + ' kamar)';
      document.getElementById('total').textContent = rupiah(perMalam * malam);
      document.getElementById('tombolPesan').disabled = kamar === 0;
    };

    formResv.querySelectorAll('.stepper').forEach((st) => {
      const inp = st.querySelector('input');
      st.querySelectorAll('[data-langkah]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const baru = (Number(inp.value) || 0) + Number(btn.dataset.langkah);
          inp.value = Math.min(Number(inp.max), Math.max(0, baru));
          hitung();
        });
      });
      inp.addEventListener('input', () => {
        const v = Math.min(Number(inp.max), Math.max(0, Math.floor(Number(inp.value) || 0)));
        if (String(v) !== inp.value) inp.value = v;
        hitung();
      });
    });

    formResv.addEventListener('submit', (ev) => {
      const total = Array.from(inputs).reduce((s, i) => s + (Number(i.value) || 0), 0);
      if (total < 1) {
        ev.preventDefault();
        alert('Pilih minimal 1 kamar.');
      } else if (total > 10) {
        ev.preventDefault();
        alert('Maksimal 10 kamar dalam satu reservasi.');
      }
    });

    hitung();
  }

  /* ------------------------------------------------------------
   * 7. Modal tambah/ubah (CRUD admin): isi form dari data-isi tombol
   * ---------------------------------------------------------- */
  document.querySelectorAll('.modal').forEach((modal) => {
    const form = modal.querySelector('form');
    if (!form) return;
    const judul = modal.querySelector('[data-judul-tambah]');
    const pratinjau = modal.querySelector('[id^=pratinjau]');

    modal.addEventListener('show.bs.modal', (ev) => {
      const tombol = ev.relatedTarget;
      if (!tombol || tombol.dataset.isi === undefined) return; // dibuka otomatis setelah error server
      const isi = JSON.parse(tombol.dataset.isi || '{}');
      const ubah = Boolean(isi.id);

      form.reset();
      form.classList.remove('was-validated');
      form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
      form.querySelector('[name=id]').value = isi.id || '';
      Object.entries(isi).forEach(([nama, nilai]) => {
        const el = form.elements[nama];
        if (el && el.type !== 'file' && nama !== 'id') el.value = nilai;
      });
      if (!ubah) {
        form.querySelectorAll('input:not([type=hidden]):not([type=file]), textarea').forEach((el) => {
          if (el.name !== 'kapasitas' && el.name !== 'fasilitas') el.value = '';
        });
      }
      if (judul) judul.textContent = ubah ? judul.dataset.judulUbah : judul.dataset.judulTambah;
      if (pratinjau) {
        pratinjau.classList.toggle('d-none', !isi.foto_url);
        if (isi.foto_url) pratinjau.src = isi.foto_url;
      }
    });

    if (modal.hasAttribute('data-buka-otomatis')) {
      bootstrap.Modal.getOrCreateInstance(modal).show();
    }
  });

  /* ------------------------------------------------------------
   * 8. Upload foto: cek ukuran & tampilkan pratinjau
   * ---------------------------------------------------------- */
  document.querySelectorAll('input[type=file][data-maks-mb]').forEach((inp) => {
    inp.addEventListener('change', () => {
      const file = inp.files[0];
      const maks = Number(inp.dataset.maksMb) * 1024 * 1024;
      let pesan = '';
      if (file && file.size > maks) pesan = 'Ukuran foto maksimal ' + inp.dataset.maksMb + ' MB.';
      else if (file && !/^image\/(jpeg|png|webp)$/.test(file.type)) pesan = 'Foto harus JPG, PNG, atau WEBP.';
      inp.setCustomValidity(pesan);
      const fb = inp.parentElement.querySelector('.invalid-feedback');
      if (fb && pesan) fb.textContent = pesan;
      inp.classList.toggle('is-invalid', Boolean(pesan));

      const img = document.getElementById(inp.dataset.pratinjau);
      if (img && file && !pesan) {
        img.src = URL.createObjectURL(file);
        img.classList.remove('d-none');
      }
    });
  });

  /* ------------------------------------------------------------
   * 9. Check-in: satu nomor kamar tidak boleh dipilih dua kali
   * ---------------------------------------------------------- */
  const formCheckin = document.getElementById('formCheckin');
  if (formCheckin) {
    const pilihan = formCheckin.querySelectorAll('.js-pilih-kamar');
    const peringatan = document.getElementById('peringatanDuplikat');
    const cekDuplikat = () => {
      const nilai = Array.from(pilihan).map((s) => s.value).filter(Boolean);
      const dobel = new Set(nilai).size !== nilai.length;
      peringatan.classList.toggle('d-none', !dobel);
      pilihan.forEach((s) => s.classList.toggle('is-invalid', dobel && nilai.filter((v) => v === s.value).length > 1));
      return dobel;
    };
    pilihan.forEach((s) => s.addEventListener('change', cekDuplikat));
    formCheckin.addEventListener('submit', (ev) => {
      if (cekDuplikat()) {
        ev.preventDefault();
      } else if (Array.from(pilihan).some((s) => !s.value)) {
        ev.preventDefault();
        alert('Tentukan nomor kamar untuk setiap kamar yang dipesan.');
      }
    });
  }
})();
