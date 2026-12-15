<?php
require '../config/koneksi.php';
require '../includes/cek_login.php';

$root = '../';
$user = wajib_login('tamu', $root);

$filter = $_GET['status'] ?? '';
if (!isset(LABEL_STATUS[$filter])) {
    $filter = '';
}

$sql = 'SELECT * FROM reservasi WHERE user_id = ?' . ($filter ? ' AND status = ?' : '') . ' ORDER BY tanggal_checkin DESC, id DESC';
$stmt = $koneksi->prepare($sql);
if ($filter) {
    $stmt->bind_param('is', $user['id'], $filter);
} else {
    $stmt->bind_param('i', $user['id']);
}
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkas = ringkasan_kamar($koneksi, array_column($daftar, 'id'), true);

// Rincian per kamar untuk panel "Detail"
$rincian = [];
if ($daftar) {
    $ids   = array_column($daftar, 'id');
    $tanda = implode(',', array_fill(0, count($ids), '?'));
    $q = $koneksi->prepare("SELECT rk.reservasi_id, t.nama, rk.harga_per_malam, k.nomor
                            FROM reservasi_kamar rk
                            JOIN tipe_kamar t ON t.id = rk.tipe_kamar_id
                            LEFT JOIN kamar k ON k.id = rk.kamar_id
                            WHERE rk.reservasi_id IN ($tanda) ORDER BY rk.id");
    $q->bind_param(str_repeat('i', count($ids)), ...$ids);
    $q->execute();
    foreach ($q->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $rincian[$r['reservasi_id']][] = $r;
    }
}

$judul = 'Reservasi Saya';
$aktif = 'reservasi_saya';
include '../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="h4 fw-bold mb-1">Reservasi Saya</h1>
    <p class="small-muted mb-0"><?= count($daftar) ?> reservasi<?= $filter ? ' berstatus ' . e(LABEL_STATUS[$filter]) : '' ?></p>
  </div>
  <ul class="nav nav-pills small">
    <?php foreach (['' => 'Semua'] + LABEL_STATUS as $kunci => $label): ?>
    <li class="nav-item">
      <a class="nav-link<?= $filter === $kunci ? ' active bg-navy' : ' text-body' ?>" href="?status=<?= e($kunci) ?>"><?= e($label) ?></a>
    </li>
    <?php endforeach; ?>
  </ul>
</div>

<?php if (!$daftar): ?>
  <div class="text-center border rounded-4 py-5 px-3">
    <i class="bi bi-journal-x fs-1 text-navy"></i>
    <p class="fw-semibold mt-2 mb-1">Belum ada reservasi<?= $filter ? ' dengan status ini' : '' ?>.</p>
    <p class="small-muted">Cek ketersediaan kamar lalu pesan dalam beberapa langkah.</p>
    <a href="../ketersediaan.php" class="btn btn-navy rounded-pill px-4">Cek Ketersediaan</a>
  </div>
<?php endif; ?>

<div class="d-grid gap-3">
  <?php foreach ($daftar as $r):
      $info  = $ringkas[$r['id']] ?? ['ringkas' => '-', 'nomor' => '', 'foto' => null];
      $malam = jumlah_malam($r['tanggal_checkin'], $r['tanggal_checkout']);
  ?>
  <div class="resv-card">
    <img src="<?= e(foto_tipe($info['foto'], $root)) ?>" alt="">
    <div class="body">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <span class="small-muted"><?= e($r['kode']) ?></span>
          <h2 class="h6 fw-bold mb-1"><?= e($info['ringkas']) ?></h2>
        </div>
        <?= badge_status($r['status']) ?>
      </div>
      <p class="small-muted mb-2">
        <i class="bi bi-calendar3"></i> <?= e(tgl($r['tanggal_checkin'])) ?> - <?= e(tgl($r['tanggal_checkout'])) ?> &middot; <?= $malam ?> malam
        <?= $info['nomor'] ? '&middot; Kamar ' . e($info['nomor']) : '' ?>
      </p>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <strong class="<?= $r['status'] === 'dibatalkan' ? 'text-decoration-line-through text-body-tertiary' : '' ?>"><?= rupiah($r['total_harga']) ?></strong>
        <div class="d-flex gap-2">
          <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" type="button" data-bs-toggle="collapse" data-bs-target="#detail<?= (int) $r['id'] ?>">Detail</button>
          <?php if ($r['status'] === 'dipesan'): ?>
          <form method="post" action="batal.php" data-konfirmasi="Batalkan reservasi <?= e($r['kode']) ?>? Tindakan ini tidak bisa dibatalkan.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button class="btn btn-sm btn-outline-danger rounded-pill px-3">Batalkan</button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="collapse" id="detail<?= (int) $r['id'] ?>">
        <hr>
        <table class="table table-sm small mb-2">
          <thead><tr><th>Tipe kamar</th><th>No. kamar</th><th class="text-end">Harga / malam</th><th class="text-end">Subtotal</th></tr></thead>
          <tbody>
          <?php foreach ($rincian[$r['id']] ?? [] as $k): ?>
            <tr>
              <td><?= e($k['nama']) ?></td>
              <td><?= $k['nomor'] ? e($k['nomor']) : '<span class="small-muted">saat check-in</span>' ?></td>
              <td class="text-end"><?= rupiah($k['harga_per_malam']) ?></td>
              <td class="text-end"><?= rupiah($k['harga_per_malam'] * $malam) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="small-muted mb-0">
          Dibuat <?= e(waktu($r['created_at'])) ?>
          <?= $r['waktu_checkin'] ? ' &middot; Check-in ' . e(waktu($r['waktu_checkin'])) : '' ?>
          <?= $r['waktu_checkout'] ? ' &middot; Check-out ' . e(waktu($r['waktu_checkout'])) : '' ?>
        </p>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>
