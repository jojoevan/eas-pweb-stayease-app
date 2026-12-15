<?php
require 'config/koneksi.php';

$root  = '';
$judul = 'Cek Ketersediaan';
$aktif = 'ketersediaan';

$checkin  = $_GET['checkin']  ?? hari_ini();
$checkout = $_GET['checkout'] ?? date('Y-m-d', strtotime('+1 day'));
$jumlah   = max(1, min(10, (int) ($_GET['jumlah'] ?? 1)));
$urut     = $_GET['urut'] ?? 'murah';
$sorot    = (int) ($_GET['tipe'] ?? 0);

$error = cek_rentang_tanggal($checkin, $checkout);
$hasil = [];
if (!$error) {
    $hasil = ketersediaan($koneksi, $checkin, $checkout);
    usort($hasil, function ($a, $b) use ($urut) {
        if ($urut === 'mahal') {
            return $b['harga_per_malam'] <=> $a['harga_per_malam'];
        }
        if ($urut === 'sisa') {
            return $b['sisa'] <=> $a['sisa'];
        }
        return $a['harga_per_malam'] <=> $b['harga_per_malam'];
    });
}
$malam        = $error ? 0 : jumlah_malam($checkin, $checkout);
$tipe_tersedia = count(array_filter($hasil, fn($t) => $t['sisa'] > 0));
$total_sisa    = array_sum(array_column($hasil, 'sisa'));

include 'includes/header.php';
?>

<form class="search-pill mb-4 js-form-tanggal" method="get" novalidate>
  <div class="seg">
    <label for="checkin">Check-in</label>
    <input type="date" id="checkin" name="checkin" value="<?= e($checkin) ?>" min="<?= hari_ini() ?>" required>
  </div>
  <div class="seg">
    <label for="checkout">Check-out</label>
    <input type="date" id="checkout" name="checkout" value="<?= e($checkout) ?>" required>
  </div>
  <div class="seg">
    <label for="jumlah">Jumlah kamar</label>
    <select id="jumlah" name="jumlah">
      <?php for ($i = 1; $i <= 5; $i++): ?>
      <option value="<?= $i ?>"<?= $i === $jumlah ? ' selected' : '' ?>><?= $i ?> kamar</option>
      <?php endfor; ?>
    </select>
  </div>
  <input type="hidden" name="urut" value="<?= e($urut) ?>">
  <button class="btn btn-navy search-btn" type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
</form>

<?php if ($error): ?>
  <div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-triangle"></i> <?= e($error) ?></div>
<?php else: ?>

<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
  <div>
    <h1 class="h4 fw-bold mb-1">Kamar tersedia</h1>
    <p class="small-muted mb-0">
      <?= e(tgl($checkin)) ?> - <?= e(tgl($checkout)) ?> &middot; <?= $malam ?> malam &middot;
      <?= $tipe_tersedia ?> dari <?= count($hasil) ?> tipe kamar tersedia
    </p>
  </div>
  <form method="get" class="js-auto-submit">
    <input type="hidden" name="checkin" value="<?= e($checkin) ?>">
    <input type="hidden" name="checkout" value="<?= e($checkout) ?>">
    <input type="hidden" name="jumlah" value="<?= $jumlah ?>">
    <select name="urut" class="form-select w-auto rounded-pill" aria-label="Urutkan">
      <option value="murah"<?= $urut === 'murah' ? ' selected' : '' ?>>Urutkan: Harga terendah</option>
      <option value="mahal"<?= $urut === 'mahal' ? ' selected' : '' ?>>Urutkan: Harga tertinggi</option>
      <option value="sisa"<?= $urut === 'sisa' ? ' selected' : '' ?>>Urutkan: Sisa kamar terbanyak</option>
    </select>
  </form>
</div>

<?php if ($total_sisa < $jumlah): ?>
  <div class="alert alert-warning rounded-3 small"><i class="bi bi-exclamation-circle"></i>
    Anda mencari <?= $jumlah ?> kamar, tetapi hanya tersisa <?= $total_sisa ?> kamar pada tanggal ini. Coba tanggal lain.</div>
<?php endif; ?>

<div class="d-grid gap-3">
  <?php foreach ($hasil as $t):
      $penuh = $t['sisa'] < 1;
      $link  = 'tamu/reservasi.php?' . http_build_query([
          'checkin' => $checkin, 'checkout' => $checkout, 'tipe' => $t['id'], 'jumlah' => min($jumlah, $t['sisa']),
      ]);
  ?>
  <div class="result-item<?= $penuh ? ' opacity-50' : '' ?><?= $sorot === (int) $t['id'] ? ' border-navy' : '' ?>">
    <img src="<?= e(foto_tipe($t['foto'], $root)) ?>" alt="<?= e($t['nama']) ?>">
    <div class="flex-grow-1">
      <?php if ($penuh): ?>
        <span class="badge text-bg-secondary rounded-pill mb-2">Penuh pada tanggal ini</span>
      <?php else: ?>
        <span class="badge badge-left rounded-pill mb-2">Tersisa <?= $t['sisa'] ?> kamar</span>
      <?php endif; ?>
      <h2 class="h5 fw-bold mb-1"><?= e($t['nama']) ?></h2>
      <p class="small-muted mb-2"><?= e($t['deskripsi']) ?> Maks. <?= (int) $t['kapasitas'] ?> tamu.</p>
      <p class="small mb-0"><?= daftar_fasilitas($t['fasilitas']) ?></p>
    </div>
    <div class="text-md-end flex-shrink-0">
      <p class="mb-0"><strong><?= rupiah($t['harga_per_malam']) ?></strong> <span class="small-muted">/ malam</span></p>
      <p class="small-muted mb-2"><?= rupiah($t['harga_per_malam'] * $malam) ?> untuk <?= $malam ?> malam</p>
      <?php if ($penuh): ?>
        <button class="btn btn-secondary rounded-pill px-4" disabled>Penuh</button>
      <?php else: ?>
        <a href="<?= e($link) ?>" class="btn btn-navy rounded-pill px-4">Pesan</a>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
