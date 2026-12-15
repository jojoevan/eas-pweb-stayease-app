<?php
require 'config/koneksi.php';

$root  = '';
$judul = 'Beranda';
$aktif = 'beranda';

$besok = date('Y-m-d', strtotime('+1 day'));
$tipe  = $koneksi->query('SELECT * FROM tipe_kamar ORDER BY harga_per_malam')->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>

<section class="hero">
  <div class="hero-text">
    <p class="mb-1 fw-semibold"><i class="bi bi-geo-alt-fill text-gold"></i> Sidoarjo, Jawa Timur</p>
    <h1>Menginap nyaman,<br>pesan kamar tanpa antre.</h1>
  </div>
  <form class="search-pill js-form-tanggal" action="ketersediaan.php" method="get" novalidate>
    <div class="seg">
      <label for="checkin">Check-in</label>
      <input type="date" id="checkin" name="checkin" value="<?= hari_ini() ?>" min="<?= hari_ini() ?>" required>
    </div>
    <div class="seg">
      <label for="checkout">Check-out</label>
      <input type="date" id="checkout" name="checkout" value="<?= $besok ?>" min="<?= $besok ?>" required>
    </div>
    <div class="seg">
      <label for="jumlah">Jumlah kamar</label>
      <select id="jumlah" name="jumlah">
        <?php for ($i = 1; $i <= 5; $i++): ?>
        <option value="<?= $i ?>"><?= $i ?> kamar</option>
        <?php endfor; ?>
      </select>
    </div>
    <button class="btn btn-navy search-btn" type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
  </form>
</section>

<section class="mt-5">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
      <h2 class="h4 fw-bold mb-1">Pilihan Tipe Kamar</h2>
      <p class="small-muted mb-0"><?= count($tipe) ?> tipe kamar, harga per malam sudah termasuk sarapan</p>
    </div>
    <a href="ketersediaan.php" class="fw-semibold text-navy text-decoration-none">Lihat ketersediaan <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="row g-4">
    <?php foreach ($tipe as $t): ?>
    <div class="col-6 col-lg-3">
      <a class="room-card" href="ketersediaan.php?tipe=<?= (int) $t['id'] ?>">
        <img src="<?= e(foto_tipe($t['foto'], $root)) ?>" alt="<?= e($t['nama']) ?>">
        <h3><?= e($t['nama']) ?></h3>
        <p class="small-muted mb-1"><?= e(strtok($t['deskripsi'], '.')) ?> &middot; <?= (int) $t['kapasitas'] ?> tamu</p>
        <p class="price mb-0"><?= rupiah($t['harga_per_malam']) ?> <span>/ malam</span></p>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="mt-5">
  <h2 class="h4 fw-bold mb-3">Fasilitas Hotel</h2>
  <div class="row g-3">
    <div class="col-6 col-lg-3"><div class="facility"><i class="bi bi-wifi"></i><h3 class="h6 fw-bold mt-2 mb-1">Wi-Fi Gratis</h3><p class="small-muted mb-0">Di semua kamar dan area umum</p></div></div>
    <div class="col-6 col-lg-3"><div class="facility"><i class="bi bi-cup-hot"></i><h3 class="h6 fw-bold mt-2 mb-1">Sarapan</h3><p class="small-muted mb-0">Prasmanan pukul 06.00-10.00</p></div></div>
    <div class="col-6 col-lg-3"><div class="facility"><i class="bi bi-water"></i><h3 class="h6 fw-bold mt-2 mb-1">Kolam Renang</h3><p class="small-muted mb-0">Outdoor, buka sampai 21.00</p></div></div>
    <div class="col-6 col-lg-3"><div class="facility"><i class="bi bi-p-circle"></i><h3 class="h6 fw-bold mt-2 mb-1">Parkir Luas</h3><p class="small-muted mb-0">Mobil dan motor, gratis</p></div></div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
