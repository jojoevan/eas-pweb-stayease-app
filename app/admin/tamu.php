<?php
require '../config/koneksi.php';
require '../includes/cek_login.php';

$admin = wajib_login('admin', '../');

$q       = trim($_GET['q'] ?? '');
$halaman = max(1, (int) ($_GET['hal'] ?? 1));
$per     = 10;
$cari    = '%' . $q . '%';

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM users WHERE role = 'tamu' AND (nama LIKE ? OR email LIKE ? OR no_hp LIKE ?)");
$stmt->bind_param('sss', $cari, $cari, $cari);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_column();

$offset = ($halaman - 1) * $per;
$stmt = $koneksi->prepare("SELECT u.id, u.nama, u.email, u.no_hp, u.created_at,
                             COUNT(r.id) AS jumlah_reservasi,
                             SUM(r.status = 'selesai') AS jumlah_selesai,
                             MAX(r.tanggal_checkin) AS terakhir
                           FROM users u LEFT JOIN reservasi r ON r.user_id = u.id
                           WHERE u.role = 'tamu' AND (u.nama LIKE ? OR u.email LIKE ? OR u.no_hp LIKE ?)
                           GROUP BY u.id ORDER BY u.nama LIMIT ? OFFSET ?");
$stmt->bind_param('sssii', $cari, $cari, $cari, $per, $offset);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$judul = 'Data Tamu';
$aktif = 'tamu';
include '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="mb-0">Data Tamu</h1>
    <p class="small-muted mb-0"><?= $total ?> tamu terdaftar<?= $q ? ' cocok dengan "' . e($q) . '"' : '' ?></p>
  </div>
</div>

<div class="panel p-0 overflow-hidden">
  <form class="d-flex flex-wrap gap-2 p-3" method="get">
    <div class="search-wrap flex-grow-1" style="max-width: 340px;">
      <i class="bi bi-search"></i>
      <input class="form-control search-input" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, atau nomor HP..." aria-label="Cari tamu">
    </div>
    <button class="btn btn-navy rounded-pill px-3">Cari</button>
    <?php if ($q): ?><a href="tamu.php" class="btn btn-light rounded-pill px-3">Reset</a><?php endif; ?>
  </form>
  <div class="table-responsive">
    <table class="table table-se">
      <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Terdaftar</th><th>Reservasi</th><th>Menginap terakhir</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($daftar as $u): ?>
        <tr>
          <td><div class="d-flex align-items-center gap-2"><span class="avatar"><?= e(inisial($u['nama'])) ?></span><strong><?= e($u['nama']) ?></strong></div></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['no_hp']) ?></td>
          <td><?= e(tgl($u['created_at'])) ?></td>
          <td><?= (int) $u['jumlah_reservasi'] ?> <span class="small-muted">(<?= (int) $u['jumlah_selesai'] ?> selesai)</span></td>
          <td><?= $u['terakhir'] ? e(tgl($u['terakhir'])) : '<span class="small-muted">-</span>' ?></td>
          <td class="text-end">
            <?php if ($u['jumlah_reservasi']): ?>
            <a href="reservasi.php?q=<?= e(urlencode($u['nama'])) ?>" class="btn btn-sm btn-light rounded-pill px-3">Lihat reservasi</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?>
        <tr><td colspan="7" class="text-center small-muted py-4">Tidak ada tamu yang cocok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 small-muted">
    <span>Menampilkan <?= count($daftar) ?> dari <?= $total ?> tamu</span>
    <?= paginasi($total, $per, $halaman, ['q' => $q]) ?>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
