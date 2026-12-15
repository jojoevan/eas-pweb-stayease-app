<?php
require '../config/koneksi.php';
require '../includes/cek_login.php';

$admin = wajib_login('admin', '../');
$hari  = hari_ini();

/** Jalankan query berparameter dan ambil satu angka. */
function angka(mysqli $db, string $sql, string $tipe = '', ...$param): int
{
    $stmt = $db->prepare($sql);
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$param);
    }
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_column();
}

$total_kamar = angka($koneksi, 'SELECT COUNT(*) FROM kamar');
$terisi      = angka($koneksi, "SELECT COUNT(DISTINCT rk.kamar_id) FROM reservasi_kamar rk JOIN reservasi r ON r.id = rk.reservasi_id WHERE r.status = 'checkin'");
$in_hari_ini = angka($koneksi, "SELECT COUNT(*) FROM reservasi WHERE tanggal_checkin = ? AND status IN ('dipesan','checkin')", 's', $hari);
$out_hari_ini = angka($koneksi, "SELECT COUNT(*) FROM reservasi WHERE tanggal_checkout = ? AND status IN ('checkin','selesai')", 's', $hari);
$menunggu    = angka($koneksi, "SELECT COUNT(*) FROM reservasi WHERE status = 'dipesan'");

// Kedatangan hari ini
$stmt = $koneksi->prepare("SELECT r.*, u.nama FROM reservasi r JOIN users u ON u.id = r.user_id
                           WHERE r.tanggal_checkin = ? AND r.status IN ('dipesan','checkin')
                           ORDER BY r.status = 'checkin', r.id");
$stmt->bind_param('s', $hari);
$stmt->execute();
$kedatangan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Harus check-out hari ini (termasuk yang terlambat check-out)
$stmt = $koneksi->prepare("SELECT r.*, u.nama FROM reservasi r JOIN users u ON u.id = r.user_id
                           WHERE r.status = 'checkin' AND r.tanggal_checkout <= ?
                           ORDER BY r.tanggal_checkout, r.id");
$stmt->bind_param('s', $hari);
$stmt->execute();
$kepergian = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkas = ringkasan_kamar($koneksi, array_merge(array_column($kedatangan, 'id'), array_column($kepergian, 'id')));

// Okupansi per tipe
$per_tipe = $koneksi->query("SELECT t.nama,
                               (SELECT COUNT(*) FROM kamar k WHERE k.tipe_kamar_id = t.id) AS total,
                               (SELECT COUNT(DISTINCT rk.kamar_id) FROM reservasi_kamar rk
                                  JOIN reservasi r ON r.id = rk.reservasi_id
                                  WHERE rk.tipe_kamar_id = t.id AND r.status = 'checkin') AS terisi
                             FROM tipe_kamar t ORDER BY t.harga_per_malam")->fetch_all(MYSQLI_ASSOC);

$perbaikan = $koneksi->query("SELECT nomor FROM kamar WHERE status = 'perbaikan' ORDER BY nomor")->fetch_all(MYSQLI_ASSOC);

$judul = 'Dashboard';
$aktif = 'dashboard';
include '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="mb-0">Dashboard</h1>
    <p class="small-muted mb-0"><?= e(tgl_panjang($hari)) ?></p>
  </div>
  <div class="user-pill bg-white"><span>Admin: <?= e($admin['nama']) ?></span><span class="avatar"><?= e(inisial($admin['nama'])) ?></span></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="panel stat d-flex gap-3 align-items-center">
      <i class="bi bi-door-open ic-navy"></i>
      <div><div class="num"><?= $terisi ?> <span class="fs-6 small-muted fw-semibold">/ <?= $total_kamar ?></span></div><div class="small-muted">Kamar terisi</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="panel stat d-flex gap-3 align-items-center">
      <i class="bi bi-box-arrow-in-right ic-green"></i>
      <div><div class="num"><?= $in_hari_ini ?></div><div class="small-muted">Check-in hari ini</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="panel stat d-flex gap-3 align-items-center">
      <i class="bi bi-box-arrow-right ic-red"></i>
      <div><div class="num"><?= $out_hari_ini ?></div><div class="small-muted">Check-out hari ini</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="panel stat d-flex gap-3 align-items-center">
      <i class="bi bi-journal-plus ic-gold"></i>
      <div><div class="num"><?= $menunggu ?></div><div class="small-muted">Menunggu check-in</div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-xl-8">
    <div class="panel p-0 overflow-hidden">
      <div class="d-flex justify-content-between align-items-center p-3 px-4">
        <h2 class="h6 fw-bold mb-0">Kedatangan hari ini</h2>
        <a href="reservasi.php" class="small text-navy fw-semibold text-decoration-none">Semua reservasi</a>
      </div>
      <div class="table-responsive">
        <table class="table table-se">
          <thead><tr><th>Kode</th><th>Tamu</th><th>Kamar dipesan</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($kedatangan as $r): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['kode']) ?></td>
              <td><?= e($r['nama']) ?></td>
              <td><?= e($ringkas[$r['id']]['ringkas'] ?? '-') ?></td>
              <td><?= e(rentang($r['tanggal_checkin'], $r['tanggal_checkout'])) ?></td>
              <td><?= badge_status($r['status']) ?></td>
              <td class="text-end">
                <?php if ($r['status'] === 'dipesan'): ?>
                  <a href="checkin.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-navy rounded-pill px-3">Check-in</a>
                <?php else: ?>
                  <span class="small-muted"><?= e($ringkas[$r['id']]['nomor'] ?? '') ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$kedatangan): ?>
            <tr><td colspan="6" class="text-center small-muted py-4">Tidak ada kedatangan hari ini.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="panel p-0 overflow-hidden mt-3">
      <div class="p-3 px-4"><h2 class="h6 fw-bold mb-0">Check-out hari ini</h2></div>
      <div class="table-responsive">
        <table class="table table-se">
          <thead><tr><th>Kode</th><th>Tamu</th><th>Nomor kamar</th><th>Total</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($kepergian as $r): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['kode']) ?>
                <?php if ($r['tanggal_checkout'] < $hari): ?><span class="badge text-bg-danger ms-1">Terlambat</span><?php endif; ?>
              </td>
              <td><?= e($r['nama']) ?></td>
              <td><?= e($ringkas[$r['id']]['nomor'] ?? '-') ?></td>
              <td><?= rupiah($r['total_harga']) ?></td>
              <td class="text-end">
                <form method="post" action="checkout.php" class="d-inline" data-konfirmasi="Proses check-out <?= e($r['kode']) ?> (<?= e($r['nama']) ?>)?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <input type="hidden" name="kembali" value="dashboard.php">
                  <button class="btn btn-sm btn-outline-danger rounded-pill px-3">Check-out</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$kepergian): ?>
            <tr><td colspan="5" class="text-center small-muted py-4">Tidak ada check-out hari ini.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="panel">
      <h2 class="h6 fw-bold mb-3">Kamar terisi per tipe</h2>
      <?php foreach ($per_tipe as $i => $t):
          $persen = $t['total'] ? round($t['terisi'] / $t['total'] * 100) : 0; ?>
      <div class="<?= $i < count($per_tipe) - 1 ? 'mb-3' : '' ?>">
        <div class="d-flex justify-content-between small"><span><?= e($t['nama']) ?></span><span class="fw-semibold"><?= (int) $t['terisi'] ?> / <?= (int) $t['total'] ?></span></div>
        <div class="progress" style="height:8px" role="progressbar" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-bar bg-navy" style="width:<?= $persen ?>%"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="panel mt-3">
      <h2 class="h6 fw-bold mb-2">Kamar dalam perbaikan</h2>
      <p class="small-muted mb-2">Tidak dihitung dalam ketersediaan.</p>
      <?php foreach ($perbaikan as $k): ?>
        <span class="badge text-bg-warning rounded-pill">Kamar <?= e($k['nomor']) ?></span>
      <?php endforeach; ?>
      <?php if (!$perbaikan): ?><span class="small-muted">Semua kamar aktif.</span><?php endif; ?>
    </div>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
