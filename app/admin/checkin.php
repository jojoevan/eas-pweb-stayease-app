<?php
/**
 * Detail reservasi + proses check-in (admin menentukan nomor kamar per baris).
 */
require '../config/koneksi.php';
require '../includes/cek_login.php';

$admin = wajib_login('admin', '../');
$id    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$hari  = hari_ini();

function ambil_reservasi(mysqli $db, int $id, bool $kunci = false): ?array
{
    $stmt = $db->prepare('SELECT r.*, u.nama, u.email, u.no_hp FROM reservasi r JOIN users u ON u.id = r.user_id WHERE r.id = ?' . ($kunci ? ' FOR UPDATE' : ''));
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Kamar aktif yang sedang kosong (tidak dipakai reservasi berstatus Check-in), dikelompokkan per tipe. */
function kamar_kosong(mysqli $db): array
{
    $hasil = [];
    $sql = "SELECT k.id, k.nomor, k.lantai, k.tipe_kamar_id FROM kamar k
            WHERE k.status = 'aktif'
              AND k.id NOT IN (SELECT rk.kamar_id FROM reservasi_kamar rk
                               JOIN reservasi r ON r.id = rk.reservasi_id
                               WHERE r.status = 'checkin' AND rk.kamar_id IS NOT NULL)
            ORDER BY k.nomor";
    foreach ($db->query($sql)->fetch_all(MYSQLI_ASSOC) as $k) {
        $hasil[(int) $k['tipe_kamar_id']][(int) $k['id']] = $k;
    }
    return $hasil;
}

function alasan_tidak_bisa_checkin(array $r, string $hari): ?string
{
    $pesan = [
        'checkin'    => 'Tamu sedang menginap. Proses check-out saat tamu meninggalkan hotel.',
        'selesai'    => 'Tamu sudah check-out. Reservasi selesai.',
        'dibatalkan' => 'Reservasi ini sudah dibatalkan.',
    ];
    if (isset($pesan[$r['status']])) {
        return $pesan[$r['status']];
    }
    if ($hari < $r['tanggal_checkin']) {
        return 'Check-in baru bisa diproses mulai ' . tgl($r['tanggal_checkin'], true) . '.';
    }
    if ($hari >= $r['tanggal_checkout']) {
        return 'Tanggal menginap sudah lewat. Batalkan reservasi ini jika tamu tidak datang.';
    }
    return null;
}

$error = '';

// ---------------------------------------------------------------
// Proses check-in
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $pilihan = array_map('intval', (array) ($_POST['kamar'] ?? []));

    $koneksi->begin_transaction();
    try {
        $r = ambil_reservasi($koneksi, $id, true);
        if (!$r) {
            throw new RuntimeException('Reservasi tidak ditemukan.');
        }
        if ($alasan = alasan_tidak_bisa_checkin($r, $hari)) {
            throw new RuntimeException($alasan);
        }

        $stmt = $koneksi->prepare('SELECT id, tipe_kamar_id FROM reservasi_kamar WHERE reservasi_id = ? FOR UPDATE');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        if (count(array_filter($pilihan)) !== count($baris)) {
            throw new RuntimeException('Tentukan nomor kamar untuk setiap kamar yang dipesan.');
        }
        if (count(array_unique(array_filter($pilihan))) !== count($baris)) {
            throw new RuntimeException('Satu nomor kamar tidak boleh dipilih dua kali.');
        }

        // Kunci baris kamar agar tidak dipakai check-in lain secara bersamaan
        $koneksi->query("SELECT id FROM kamar WHERE status = 'aktif' FOR UPDATE");
        $kosong = kamar_kosong($koneksi);

        $upd = $koneksi->prepare('UPDATE reservasi_kamar SET kamar_id = ? WHERE id = ?');
        foreach ($baris as $b) {
            $kamar_id = $pilihan[$b['id']] ?? 0;
            if (!isset($kosong[(int) $b['tipe_kamar_id']][$kamar_id])) {
                throw new RuntimeException('Kamar yang dipilih tidak sesuai tipe atau sudah tidak kosong. Muat ulang halaman.');
            }
            $upd->bind_param('ii', $kamar_id, $b['id']);
            $upd->execute();
        }

        $stmt = $koneksi->prepare("UPDATE reservasi SET status = 'checkin', waktu_checkin = NOW() WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $koneksi->commit();
        set_flash('success', 'Check-in <strong>' . e($r['kode']) . '</strong> berhasil diproses.');
        redirect('checkin.php?id=' . $id);
    } catch (RuntimeException $ex) {
        $koneksi->rollback();
        $error = $ex->getMessage();
    } catch (mysqli_sql_exception $ex) {
        $koneksi->rollback();
        $error = 'Check-in gagal disimpan. Silakan coba lagi.';
    }
}

// ---------------------------------------------------------------
// Tampilan
// ---------------------------------------------------------------
$r = ambil_reservasi($koneksi, $id);
if (!$r) {
    set_flash('danger', 'Reservasi tidak ditemukan.');
    redirect('reservasi.php');
}

$stmt = $koneksi->prepare('SELECT rk.*, t.nama AS tipe, k.nomor FROM reservasi_kamar rk
                           JOIN tipe_kamar t ON t.id = rk.tipe_kamar_id
                           LEFT JOIN kamar k ON k.id = rk.kamar_id
                           WHERE rk.reservasi_id = ? ORDER BY t.harga_per_malam, rk.id');
$stmt->bind_param('i', $id);
$stmt->execute();
$baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$malam   = jumlah_malam($r['tanggal_checkin'], $r['tanggal_checkout']);
$ringkas = ringkasan_kamar($koneksi, [$id])[$id]['ringkas'] ?? '-';
$alasan  = alasan_tidak_bisa_checkin($r, $hari);
$kosong  = $alasan ? [] : kamar_kosong($koneksi);

// Hitung urutan "kamar 1 dari 2" per tipe dan pilihan awal yang berbeda-beda
$jumlah_tipe = array_count_values(array_column($baris, 'tipe_kamar_id'));
$urut_tipe   = [];
$kurang      = false;

$judul = 'Reservasi ' . $r['kode'];
$aktif = 'reservasi';
include '../includes/admin_header.php';
?>

<a href="reservasi.php" class="small-muted text-decoration-none"><i class="bi bi-chevron-left"></i> Reservasi</a>
<div class="d-flex flex-wrap align-items-center gap-3 mt-1 mb-4">
  <h1 class="mb-0"><?= $r['status'] === 'dipesan' ? 'Check-in' : 'Reservasi' ?> <?= e($r['kode']) ?></h1>
  <?= badge_status($r['status']) ?>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-triangle"></i> <?= e($error) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="panel">
      <h2 class="h6 fw-bold mb-3">Detail reservasi</h2>
      <div class="d-flex align-items-center gap-3 mb-3">
        <span class="avatar" style="width:44px;height:44px;"><?= e(inisial($r['nama'])) ?></span>
        <div>
          <strong><?= e($r['nama']) ?></strong>
          <div class="small-muted"><?= e($r['no_hp']) ?></div>
          <div class="small-muted"><?= e($r['email']) ?></div>
        </div>
      </div>
      <dl class="row small mb-0">
        <dt class="col-5 fw-normal small-muted">Check-in</dt><dd class="col-7"><?= e(tgl($r['tanggal_checkin'], true)) ?></dd>
        <dt class="col-5 fw-normal small-muted">Check-out</dt><dd class="col-7"><?= e(tgl($r['tanggal_checkout'], true)) ?></dd>
        <dt class="col-5 fw-normal small-muted">Lama</dt><dd class="col-7"><?= $malam ?> malam</dd>
        <dt class="col-5 fw-normal small-muted">Dipesan</dt><dd class="col-7"><?= e($ringkas) ?></dd>
        <dt class="col-5 fw-normal small-muted">Dibuat</dt><dd class="col-7"><?= e(waktu($r['created_at'])) ?></dd>
        <?php if ($r['waktu_checkin']): ?>
        <dt class="col-5 fw-normal small-muted">Waktu check-in</dt><dd class="col-7"><?= e(waktu($r['waktu_checkin'])) ?></dd>
        <?php endif; ?>
        <?php if ($r['waktu_checkout']): ?>
        <dt class="col-5 fw-normal small-muted">Waktu check-out</dt><dd class="col-7"><?= e(waktu($r['waktu_checkout'])) ?></dd>
        <?php endif; ?>
        <dt class="col-5 fw-normal small-muted">Total</dt><dd class="col-7 fw-bold"><?= rupiah($r['total_harga']) ?></dd>
      </dl>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="panel">
    <?php if (!$alasan): ?>
      <h2 class="h6 fw-bold mb-1">Tentukan nomor kamar</h2>
      <p class="small-muted mb-3">Pilihan hanya berisi kamar berstatus Aktif yang sedang kosong.</p>

      <form method="post" id="formCheckin">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="d-grid gap-2 mb-4">
          <?php foreach ($baris as $b):
              $tid = (int) $b['tipe_kamar_id'];
              $ke  = $urut_tipe[$tid] = ($urut_tipe[$tid] ?? 0) + 1;
              $opsi = array_values($kosong[$tid] ?? []);
              $default = isset($opsi[$ke - 1]) ? (int) $opsi[$ke - 1]['id'] : null;
              if (!$default) { $kurang = true; }
          ?>
          <div class="assign-row">
            <i class="bi bi-door-closed fs-4 text-navy"></i>
            <div class="flex-grow-1">
              <strong><?= e($b['tipe']) ?></strong> <span class="small-muted">kamar <?= $ke ?> dari <?= $jumlah_tipe[$tid] ?></span>
              <div class="small-muted"><?= rupiah($b['harga_per_malam']) ?> / malam</div>
            </div>
            <select class="form-select w-auto js-pilih-kamar" name="kamar[<?= (int) $b['id'] ?>]" required aria-label="Nomor kamar">
              <option value="">Pilih kamar</option>
              <?php foreach ($opsi as $k): ?>
              <option value="<?= (int) $k['id'] ?>"<?= (int) $k['id'] === $default ? ' selected' : '' ?>>Kamar <?= e($k['nomor']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endforeach; ?>
        </div>

        <?php if ($kurang): ?>
        <div class="alert alert-warning small rounded-3"><i class="bi bi-exclamation-circle"></i>
          Kamar kosong untuk salah satu tipe tidak mencukupi. Proses check-out tamu sebelumnya atau ubah status kamar Perbaikan terlebih dahulu.</div>
        <?php endif; ?>
        <div id="peringatanDuplikat" class="alert alert-danger small rounded-3 d-none">Satu nomor kamar tidak boleh dipilih dua kali.</div>

        <div class="d-flex flex-wrap justify-content-between gap-2">
          <button type="submit" form="formBatal" class="btn btn-outline-danger rounded-pill px-3"><i class="bi bi-x-circle"></i> Batalkan Reservasi</button>
          <button class="btn btn-navy rounded-pill px-4" <?= $kurang ? 'disabled' : '' ?>><i class="bi bi-box-arrow-in-right"></i> Proses Check-in</button>
        </div>
      </form>
    <?php else: ?>
      <h2 class="h6 fw-bold mb-3">Kamar dalam reservasi</h2>
      <div class="table-responsive">
        <table class="table table-se">
          <thead><tr><th>Tipe kamar</th><th>No. kamar</th><th class="text-end">Harga / malam</th><th class="text-end">Subtotal</th></tr></thead>
          <tbody>
          <?php foreach ($baris as $b): ?>
            <tr>
              <td><?= e($b['tipe']) ?></td>
              <td><?= $b['nomor'] ? '<strong>' . e($b['nomor']) . '</strong>' : '<span class="small-muted">belum ditentukan</span>' ?></td>
              <td class="text-end"><?= rupiah($b['harga_per_malam']) ?></td>
              <td class="text-end"><?= rupiah($b['harga_per_malam'] * $malam) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="small-muted mt-3 mb-3"><i class="bi bi-info-circle"></i> <?= e($alasan) ?></p>
      <div class="d-flex flex-wrap gap-2">
        <?php if ($r['status'] === 'checkin'): ?>
        <form method="post" action="checkout.php" data-konfirmasi="Proses check-out <?= e($r['kode']) ?>?">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <input type="hidden" name="kembali" value="checkin.php?id=<?= $id ?>">
          <button class="btn btn-outline-danger rounded-pill px-3"><i class="bi bi-box-arrow-right"></i> Proses Check-out</button>
        </form>
        <?php elseif ($r['status'] === 'dipesan'): ?>
        <button type="submit" form="formBatal" class="btn btn-outline-danger rounded-pill px-3"><i class="bi bi-x-circle"></i> Batalkan Reservasi</button>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($r['status'] === 'dipesan'): ?>
<form method="post" action="reservasi.php" id="formBatal" data-konfirmasi="Batalkan reservasi <?= e($r['kode']) ?> atas nama <?= e($r['nama']) ?>?">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="batal">
  <input type="hidden" name="id" value="<?= $id ?>">
</form>
<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
