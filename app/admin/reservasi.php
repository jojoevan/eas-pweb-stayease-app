<?php
require '../config/koneksi.php';
require '../includes/cek_login.php';

$admin = wajib_login('admin', '../');

// ---------------------------------------------------------------
// Aksi: admin membatalkan reservasi (hanya yang masih Dipesan)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'batal') {
        $stmt = $koneksi->prepare("UPDATE reservasi SET status = 'dibatalkan' WHERE id = ? AND status = 'dipesan'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if ($stmt->affected_rows === 1) {
            set_flash('success', 'Reservasi berhasil dibatalkan.');
        } else {
            set_flash('danger', 'Hanya reservasi berstatus Dipesan yang bisa dibatalkan.');
        }
    }
    redirect('reservasi.php');
}

// ---------------------------------------------------------------
// Daftar + pencarian + filter
// ---------------------------------------------------------------
$q       = trim($_GET['q'] ?? '');
$status  = $_GET['status'] ?? '';
$halaman = max(1, (int) ($_GET['hal'] ?? 1));
$per     = 10;
if (!isset(LABEL_STATUS[$status])) {
    $status = '';
}

$where  = [];
$tipe   = '';
$params = [];
if ($q !== '') {
    $where[]  = '(r.kode LIKE ? OR u.nama LIKE ?)';
    $cari     = '%' . $q . '%';
    $tipe    .= 'ss';
    $params[] = $cari;
    $params[] = $cari;
}
if ($status !== '') {
    $where[]  = 'r.status = ?';
    $tipe    .= 's';
    $params[] = $status;
}
$sql_where = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM reservasi r JOIN users u ON u.id = r.user_id $sql_where");
if ($tipe) {
    $stmt->bind_param($tipe, ...$params);
}
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_column();

$offset = ($halaman - 1) * $per;
$stmt = $koneksi->prepare("SELECT r.*, u.nama FROM reservasi r JOIN users u ON u.id = r.user_id $sql_where
                           ORDER BY r.id DESC LIMIT ? OFFSET ?");
$stmt->bind_param($tipe . 'ii', ...[...$params, $per, $offset]);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkas = ringkasan_kamar($koneksi, array_column($daftar, 'id'));
$hari    = hari_ini();

$judul = 'Reservasi';
$aktif = 'reservasi';
include '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="mb-0">Reservasi</h1>
    <p class="small-muted mb-0"><?= $total ?> reservasi<?= ($q || $status) ? ' sesuai filter' : '' ?></p>
  </div>
</div>

<div class="panel p-0 overflow-hidden">
  <form class="d-flex flex-wrap gap-2 p-3" method="get">
    <div class="search-wrap flex-grow-1" style="max-width: 340px;">
      <i class="bi bi-search"></i>
      <input class="form-control search-input" name="q" value="<?= e($q) ?>" placeholder="Cari kode reservasi atau nama tamu..." aria-label="Cari">
    </div>
    <select name="status" class="form-select w-auto rounded-pill js-auto-submit-el" aria-label="Filter status">
      <option value="">Semua status</option>
      <?php foreach (LABEL_STATUS as $k => $label): ?>
      <option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-navy rounded-pill px-3">Cari</button>
    <?php if ($q || $status): ?><a href="reservasi.php" class="btn btn-light rounded-pill px-3">Reset</a><?php endif; ?>
  </form>

  <div class="table-responsive">
    <table class="table table-se">
      <thead><tr><th>Kode</th><th>Tamu</th><th>Kamar dipesan</th><th>Tanggal</th><th>Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($daftar as $r):
          $bisa_checkin = $r['status'] === 'dipesan' && $hari >= $r['tanggal_checkin'] && $hari < $r['tanggal_checkout'];
      ?>
        <tr>
          <td class="fw-semibold"><?= e($r['kode']) ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($ringkas[$r['id']]['ringkas'] ?? '-') ?>
            <?php if (!empty($ringkas[$r['id']]['nomor'])): ?><div class="small-muted">Kamar <?= e($ringkas[$r['id']]['nomor']) ?></div><?php endif; ?>
          </td>
          <td><?= e(tgl($r['tanggal_checkin'])) ?><div class="small-muted"><?= jumlah_malam($r['tanggal_checkin'], $r['tanggal_checkout']) ?> malam</div></td>
          <td><?= rupiah($r['total_harga']) ?></td>
          <td><?= badge_status($r['status']) ?></td>
          <td class="text-end">
            <a href="checkin.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm <?= $bisa_checkin ? 'btn-navy' : 'btn-light' ?> rounded-pill px-3">
              <?= $bisa_checkin ? 'Check-in' : 'Detail' ?>
            </a>
            <?php if ($r['status'] === 'checkin'): ?>
            <form method="post" action="checkout.php" class="d-inline" data-konfirmasi="Proses check-out <?= e($r['kode']) ?>?">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <input type="hidden" name="kembali" value="reservasi.php">
              <button class="btn btn-sm btn-outline-danger rounded-pill px-3">Check-out</button>
            </form>
            <?php elseif ($r['status'] === 'dipesan'): ?>
            <form method="post" class="d-inline" data-konfirmasi="Batalkan reservasi <?= e($r['kode']) ?> atas nama <?= e($r['nama']) ?>?">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="batal">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-sm btn-light text-danger rounded-pill" title="Batalkan" aria-label="Batalkan"><i class="bi bi-x-lg"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?>
        <tr><td colspan="7" class="text-center small-muted py-4">Tidak ada reservasi yang cocok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 small-muted">
    <span>Menampilkan <?= count($daftar) ?> dari <?= $total ?> reservasi</span>
    <?= paginasi($total, $per, $halaman, ['q' => $q, 'status' => $status]) ?>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
