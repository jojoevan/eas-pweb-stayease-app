<?php
require '../config/koneksi.php';
require '../includes/cek_login.php';

$root = '../';
$user = wajib_login('tamu', $root);

$sumber   = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$checkin  = $sumber['checkin']  ?? hari_ini();
$checkout = $sumber['checkout'] ?? date('Y-m-d', strtotime('+1 day'));
$error    = cek_rentang_tanggal($checkin, $checkout);

// ---------------------------------------------------------------
// Simpan reservasi
// ---------------------------------------------------------------
$qty = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    cek_csrf();
    foreach ((array) ($_POST['qty'] ?? []) as $tipe_id => $n) {
        $n = (int) $n;
        if ($n > 0) {
            $qty[(int) $tipe_id] = $n;
        }
    }
    $total_kamar = array_sum($qty);

    if ($total_kamar < 1) {
        $error = 'Pilih minimal 1 kamar.';
    } elseif ($total_kamar > 10) {
        $error = 'Maksimal 10 kamar dalam satu reservasi.';
    } else {
        $koneksi->begin_transaction();
        try {
            // Kunci baris tipe kamar yang dipesan agar dua tamu tidak memesan kamar terakhir bersamaan
            $ids   = array_keys($qty);
            $tanda = implode(',', array_fill(0, count($ids), '?'));
            $kunci = $koneksi->prepare("SELECT id FROM tipe_kamar WHERE id IN ($tanda) FOR UPDATE");
            $kunci->bind_param(str_repeat('i', count($ids)), ...$ids);
            $kunci->execute();
            if ($kunci->get_result()->num_rows !== count($ids)) {
                throw new RuntimeException('Tipe kamar tidak ditemukan.');
            }

            $stok  = ketersediaan($koneksi, $checkin, $checkout);
            $malam = jumlah_malam($checkin, $checkout);
            $total = 0;
            foreach ($qty as $tipe_id => $n) {
                if ($n > $stok[$tipe_id]['sisa']) {
                    throw new RuntimeException($stok[$tipe_id]['nama'] . ' hanya tersisa ' . $stok[$tipe_id]['sisa'] . ' kamar pada tanggal tersebut.');
                }
                $total += $n * $stok[$tipe_id]['harga_per_malam'] * $malam;
            }

            // Kode sementara yang unik, lalu diganti RSV-xxxx sesuai id
            $kode_sementara = 'TMP-' . bin2hex(random_bytes(6));
            $ins = $koneksi->prepare('INSERT INTO reservasi (kode, user_id, tanggal_checkin, tanggal_checkout, total_harga) VALUES (?, ?, ?, ?, ?)');
            $ins->bind_param('sissi', $kode_sementara, $user['id'], $checkin, $checkout, $total);
            $ins->execute();
            $reservasi_id = $ins->insert_id;
            $kode = sprintf('RSV-%04d', $reservasi_id);

            $upd = $koneksi->prepare('UPDATE reservasi SET kode = ? WHERE id = ?');
            $upd->bind_param('si', $kode, $reservasi_id);
            $upd->execute();

            // Satu baris per kamar, dengan snapshot harga saat ini
            $rk = $koneksi->prepare('INSERT INTO reservasi_kamar (reservasi_id, tipe_kamar_id, harga_per_malam) VALUES (?, ?, ?)');
            foreach ($qty as $tipe_id => $n) {
                $harga = (int) $stok[$tipe_id]['harga_per_malam'];
                for ($i = 0; $i < $n; $i++) {
                    $rk->bind_param('iii', $reservasi_id, $tipe_id, $harga);
                    $rk->execute();
                }
            }

            $koneksi->commit();
            set_flash('success', 'Reservasi <strong>' . e($kode) . '</strong> berhasil dibuat. Tunjukkan kode ini kepada petugas saat check-in. Pembayaran dilakukan di hotel.');
            redirect('reservasi_saya.php');
        } catch (RuntimeException $ex) {
            $koneksi->rollback();
            $error = $ex->getMessage();
        } catch (mysqli_sql_exception $ex) {
            $koneksi->rollback();
            $error = 'Reservasi gagal disimpan. Silakan coba lagi.';
        }
    }
}

// ---------------------------------------------------------------
// Data untuk tampilan
// ---------------------------------------------------------------
$stok  = cek_rentang_tanggal($checkin, $checkout) ? [] : ketersediaan($koneksi, $checkin, $checkout);
$malam = $stok ? jumlah_malam($checkin, $checkout) : 0;
if (!$qty && isset($_GET['tipe'])) {
    $qty[(int) $_GET['tipe']] = max(1, (int) ($_GET['jumlah'] ?? 1));
}

$stmt = $koneksi->prepare('SELECT no_hp FROM users WHERE id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$no_hp = $stmt->get_result()->fetch_column();

$foto_utama = null;
foreach ($stok as $t) {
    if (isset($qty[$t['id']])) {
        $foto_utama = $t;
        break;
    }
}

$judul = 'Buat Reservasi';
$aktif = 'ketersediaan';
include '../includes/header.php';
$kembali = '../ketersediaan.php?' . http_build_query(['checkin' => $checkin, 'checkout' => $checkout]);
?>

<a href="<?= e($kembali) ?>" class="small-muted text-decoration-none"><i class="bi bi-chevron-left"></i> Kembali ke hasil pencarian</a>
<h1 class="h3 fw-bold mt-2 mb-3">Buat Reservasi</h1>

<?php if ($error): ?>
  <div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-triangle"></i> <?= e($error) ?></div>
<?php endif; ?>

<?php if ($stok): ?>
<div class="gallery mb-4">
  <?php
  $urutan_foto = $stok;
  if ($foto_utama) {
      unset($urutan_foto[$foto_utama['id']]);
      array_unshift($urutan_foto, $foto_utama);
  }
  $galeri = array_slice($urutan_foto, 0, 4);
  foreach ($galeri as $i => $t): ?>
    <img src="<?= e(foto_tipe($t['foto'], $root)) ?>" alt="<?= e($t['nama']) ?>">
    <?php if ($i === 2): ?><img src="../assets/img/hotel.jpg" alt="Hotel StayEase"><?php endif; ?>
  <?php endforeach; ?>
</div>

<form method="post" id="formReservasi" data-malam="<?= $malam ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="checkin" value="<?= e($checkin) ?>">
  <input type="hidden" name="checkout" value="<?= e($checkout) ?>">

  <div class="row g-4 g-lg-5">
    <div class="col-lg-7">
      <h2 class="h5 fw-bold mb-1">Pilih jumlah kamar per tipe</h2>
      <p class="small-muted">Nomor kamar ditentukan oleh petugas saat check-in.</p>

      <?php foreach ($stok as $t):
          $penuh = $t['sisa'] < 1;
          $nilai = min((int) ($qty[$t['id']] ?? 0), (int) $t['sisa']);
      ?>
      <div class="stepper-row<?= $penuh ? ' text-body-tertiary' : '' ?>">
        <div>
          <strong><?= e($t['nama']) ?></strong>
          <div class="small<?= $penuh ? '' : ' small-muted' ?>">
            <?= $penuh ? 'Penuh pada tanggal ini' : rupiah($t['harga_per_malam']) . ' / malam &middot; tersisa ' . $t['sisa'] ?>
          </div>
        </div>
        <div class="stepper">
          <button type="button" data-langkah="-1" aria-label="Kurangi" <?= $penuh ? 'disabled' : '' ?>>&minus;</button>
          <input type="number" class="stepper-input" name="qty[<?= (int) $t['id'] ?>]" value="<?= $nilai ?>" min="0" max="<?= (int) $t['sisa'] ?>"
                 data-nama="<?= e($t['nama']) ?>" data-harga="<?= (int) $t['harga_per_malam'] ?>" aria-label="Jumlah <?= e($t['nama']) ?>" <?= $penuh ? 'readonly' : '' ?>>
          <button type="button" data-langkah="1" aria-label="Tambah" <?= $penuh ? 'disabled' : '' ?>>+</button>
        </div>
      </div>
      <?php endforeach; ?>

      <h2 class="h5 fw-bold mt-4 mb-3">Data pemesan</h2>
      <div class="d-flex flex-wrap align-items-center gap-3 border rounded-4 p-3">
        <span class="avatar" style="width:44px;height:44px;"><?= e(inisial($user['nama'])) ?></span>
        <div>
          <strong><?= e($user['nama']) ?></strong>
          <div class="small-muted"><?= e($user['email']) ?> &middot; <?= e($no_hp) ?></div>
        </div>
        <span class="ms-md-auto small-muted">Diambil dari akun Anda</span>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="booking-card">
        <p class="mb-3"><span class="h4 fw-bold" id="hargaPerMalam">Rp 0</span> <span class="small-muted">/ malam</span></p>
        <div class="date-box mb-1">
          <div><label>CHECK-IN</label><?= e(tgl($checkin, true)) ?></div>
          <div><label>CHECK-OUT</label><?= e(tgl($checkout, true)) ?></div>
        </div>
        <p class="small mb-3"><a href="<?= e($kembali) ?>" class="text-navy">Ubah tanggal</a> &middot; <?= $malam ?> malam</p>
        <div id="rincian" class="small mb-3"><p class="small-muted mb-0">Belum ada kamar dipilih.</p></div>
        <hr>
        <div class="d-flex justify-content-between fw-bold mb-3"><span id="labelTotal">Total (0 kamar)</span><span id="total">Rp 0</span></div>
        <button class="btn btn-navy w-100 py-2 rounded-3 fw-semibold" id="tombolPesan">Pesan Sekarang</button>
        <p class="small-muted text-center mt-2 mb-0"><i class="bi bi-info-circle"></i> Pembayaran dilakukan di hotel saat check-in</p>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
