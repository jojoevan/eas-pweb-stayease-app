<?php
require '../config/koneksi.php';
require '../includes/cek_login.php';

$admin = wajib_login('admin', '../');
$folder_upload = __DIR__ . '/../uploads/';

$form   = ['id' => '', 'nama' => '', 'deskripsi' => '', 'harga_per_malam' => '', 'kapasitas' => '2', 'fasilitas' => 'Wi-Fi, AC, TV, Sarapan'];
$errors = [];

/**
 * Validasi + simpan file foto. Mengembalikan nama file baru, null bila tidak ada upload.
 * Melempar RuntimeException bila file tidak valid.
 */
function simpan_foto(array $file, string $folder): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload foto gagal (kode ' . (int) $file['error'] . ').');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 2 MB.');
    }
    // Cek isi file sebenarnya, bukan hanya ekstensi dari nama file
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ekstensi || !getimagesize($file['tmp_name'])) {
        throw new RuntimeException('Foto harus berupa gambar JPG, PNG, atau WEBP.');
    }
    $nama = 'tipe_' . bin2hex(random_bytes(8)) . '.' . $ekstensi;
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) {
        throw new RuntimeException('Foto tidak bisa disimpan. Pastikan folder uploads bisa ditulis.');
    }
    return $nama;
}

function hapus_foto(?string $foto, string $folder): void
{
    if ($foto && basename($foto) === $foto && is_file($folder . $foto)) {
        unlink($folder . $foto);
    }
}

// ---------------------------------------------------------------
// Aksi POST: simpan (tambah/ubah) dan hapus
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $q = $koneksi->prepare('SELECT nama, foto FROM tipe_kamar WHERE id = ?');
        $q->bind_param('i', $id);
        $q->execute();
        $lama = $q->get_result()->fetch_assoc();
        try {
            $stmt = $koneksi->prepare('DELETE FROM tipe_kamar WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if ($lama) {
                hapus_foto($lama['foto'], $folder_upload);
                set_flash('success', 'Tipe kamar <strong>' . e($lama['nama']) . '</strong> dihapus.');
            }
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1451) {
                throw $ex;
            }
            set_flash('danger', 'Tipe kamar <strong>' . e($lama['nama'] ?? '') . '</strong> tidak bisa dihapus karena masih memiliki kamar atau pernah dipesan.');
        }
        redirect('tipe_kamar.php');
    }

    if ($aksi === 'simpan') {
        foreach ($form as $k => $_) {
            $form[$k] = trim($_POST[$k] ?? '');
        }
        $id = (int) $form['id'];

        if (panjang_teks($form['nama']) < 3 || panjang_teks($form['nama']) > 50) {
            $errors['nama'] = 'Nama tipe 3-50 karakter.';
        }
        if ($form['deskripsi'] === '' || panjang_teks($form['deskripsi']) > 500) {
            $errors['deskripsi'] = 'Deskripsi wajib diisi (maks. 500 karakter).';
        }
        $harga = filter_var($form['harga_per_malam'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 50000, 'max_range' => 100000000]]);
        if ($harga === false) {
            $errors['harga_per_malam'] = 'Harga berupa angka antara 50.000 dan 100.000.000.';
        }
        $kapasitas = filter_var($form['kapasitas'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
        if ($kapasitas === false) {
            $errors['kapasitas'] = 'Kapasitas 1-10 tamu.';
        }
        if ($form['fasilitas'] === '' || panjang_teks($form['fasilitas']) > 255) {
            $errors['fasilitas'] = 'Fasilitas wajib diisi, pisahkan dengan koma.';
        }

        $foto_baru = null;
        if (!$errors) {
            try {
                $foto_baru = simpan_foto($_FILES['foto'] ?? [], $folder_upload);
            } catch (RuntimeException $ex) {
                $errors['foto'] = $ex->getMessage();
            }
        }

        if (!$errors) {
            try {
                if ($id) {
                    $q = $koneksi->prepare('SELECT foto FROM tipe_kamar WHERE id = ?');
                    $q->bind_param('i', $id);
                    $q->execute();
                    $foto_lama = $q->get_result()->fetch_column();

                    $stmt = $koneksi->prepare('UPDATE tipe_kamar SET nama = ?, deskripsi = ?, harga_per_malam = ?, kapasitas = ?, fasilitas = ?, foto = COALESCE(?, foto) WHERE id = ?');
                    $stmt->bind_param('ssiissi', $form['nama'], $form['deskripsi'], $harga, $kapasitas, $form['fasilitas'], $foto_baru, $id);
                    $stmt->execute();
                    if ($foto_baru) {
                        hapus_foto($foto_lama ?: null, $folder_upload);
                    }
                    set_flash('success', 'Tipe kamar <strong>' . e($form['nama']) . '</strong> diperbarui. Harga baru berlaku untuk reservasi berikutnya.');
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tipe_kamar (nama, deskripsi, harga_per_malam, kapasitas, fasilitas, foto) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('ssiiss', $form['nama'], $form['deskripsi'], $harga, $kapasitas, $form['fasilitas'], $foto_baru);
                    $stmt->execute();
                    set_flash('success', 'Tipe kamar <strong>' . e($form['nama']) . '</strong> ditambahkan.');
                }
                redirect('tipe_kamar.php');
            } catch (mysqli_sql_exception $ex) {
                hapus_foto($foto_baru, $folder_upload);
                if ($ex->getCode() !== 1062) {
                    throw $ex;
                }
                $errors['nama'] = 'Nama tipe kamar sudah dipakai.';
            }
        }
    }
}

// ---------------------------------------------------------------
// Daftar
// ---------------------------------------------------------------
$q = trim($_GET['q'] ?? '');
$cari = '%' . $q . '%';
$stmt = $koneksi->prepare("SELECT t.*,
                             (SELECT COUNT(*) FROM kamar k WHERE k.tipe_kamar_id = t.id) AS jumlah_kamar,
                             (SELECT COUNT(*) FROM kamar k WHERE k.tipe_kamar_id = t.id AND k.status = 'aktif') AS kamar_aktif
                           FROM tipe_kamar t WHERE t.nama LIKE ? OR t.fasilitas LIKE ?
                           ORDER BY t.harga_per_malam");
$stmt->bind_param('ss', $cari, $cari);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

function kelas(array $errors, string $k, string $dasar = 'form-control'): string
{
    return $dasar . (isset($errors[$k]) ? ' is-invalid' : '');
}

$judul = 'Tipe Kamar';
$aktif = 'tipe_kamar';
include '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="mb-0">Tipe Kamar</h1>
    <p class="small-muted mb-0"><?= count($daftar) ?> tipe kamar<?= $q ? ' cocok dengan "' . e($q) . '"' : '' ?></p>
  </div>
  <button class="btn btn-navy rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#formTipe" data-isi="{}"><i class="bi bi-plus-lg"></i> Tambah Tipe Kamar</button>
</div>

<div class="panel p-0 overflow-hidden">
  <form class="d-flex flex-wrap gap-2 p-3" method="get">
    <div class="search-wrap flex-grow-1" style="max-width: 320px;">
      <i class="bi bi-search"></i>
      <input class="form-control search-input" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau fasilitas..." aria-label="Cari">
    </div>
    <button class="btn btn-navy rounded-pill px-3">Cari</button>
    <?php if ($q): ?><a href="tipe_kamar.php" class="btn btn-light rounded-pill px-3">Reset</a><?php endif; ?>
  </form>
  <div class="table-responsive">
    <table class="table table-se">
      <thead><tr><th>Foto</th><th>Tipe Kamar</th><th>Harga / malam</th><th>Kapasitas</th><th>Fasilitas</th><th>Kamar</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($daftar as $t):
          $isi = json_encode(array_intersect_key($t, $form) + ['foto_url' => foto_tipe($t['foto'], '../')]);
      ?>
        <tr>
          <td><img src="<?= e(foto_tipe($t['foto'], '../')) ?>" alt="" class="thumb"></td>
          <td><strong><?= e($t['nama']) ?></strong><div class="small-muted text-truncate" style="max-width:260px"><?= e($t['deskripsi']) ?></div></td>
          <td><?= rupiah($t['harga_per_malam']) ?></td>
          <td><?= (int) $t['kapasitas'] ?> tamu</td>
          <td class="small"><?= e($t['fasilitas']) ?></td>
          <td><?= (int) $t['kamar_aktif'] ?> aktif<div class="small-muted">dari <?= (int) $t['jumlah_kamar'] ?></div></td>
          <td class="text-end">
            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#formTipe" data-isi="<?= e($isi) ?>" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline" data-konfirmasi="Hapus tipe kamar <?= e($t['nama']) ?>?">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <button class="btn btn-sm btn-light text-danger" title="Hapus" aria-label="Hapus"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?>
        <tr><td colspan="7" class="text-center small-muted py-4">Tidak ada tipe kamar.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah/Ubah Tipe Kamar -->
<div class="modal fade" id="formTipe" tabindex="-1" aria-labelledby="judulFormTipe" <?= $errors ? 'data-buka-otomatis' : '' ?>>
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form class="modal-content rounded-4 needs-validation" method="post" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= e($form['id']) ?>">
      <div class="modal-header border-0">
        <h2 class="modal-title h5 fw-bold" id="judulFormTipe" data-judul-tambah="Tambah Tipe Kamar" data-judul-ubah="Ubah Tipe Kamar"><?= $form['id'] ? 'Ubah' : 'Tambah' ?> Tipe Kamar</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body pt-0">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold" for="nama">Nama tipe</label>
            <input class="<?= kelas($errors, 'nama') ?>" id="nama" name="nama" value="<?= e($form['nama']) ?>" minlength="3" maxlength="50" placeholder="Contoh: Deluxe Room" required>
            <div class="invalid-feedback"><?= e($errors['nama'] ?? 'Nama tipe 3-50 karakter.') ?></div>
          </div>
          <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold" for="harga">Harga / malam (Rp)</label>
            <input type="number" class="<?= kelas($errors, 'harga_per_malam') ?>" id="harga" name="harga_per_malam" value="<?= e($form['harga_per_malam']) ?>" min="50000" max="100000000" step="1000" required>
            <div class="invalid-feedback"><?= e($errors['harga_per_malam'] ?? 'Minimal Rp 50.000.') ?></div>
          </div>
          <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold" for="kapasitas">Kapasitas (tamu)</label>
            <input type="number" class="<?= kelas($errors, 'kapasitas') ?>" id="kapasitas" name="kapasitas" value="<?= e($form['kapasitas']) ?>" min="1" max="10" required>
            <div class="invalid-feedback"><?= e($errors['kapasitas'] ?? '1-10 tamu.') ?></div>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold" for="deskripsi">Deskripsi</label>
            <textarea class="<?= kelas($errors, 'deskripsi') ?>" id="deskripsi" name="deskripsi" rows="2" maxlength="500" placeholder="Contoh: 1 King bed, 32 m². Lebih lega dengan meja kerja." required><?= e($form['deskripsi']) ?></textarea>
            <div class="form-text">Kalimat pertama (sebelum titik) tampil di kartu beranda.</div>
            <div class="invalid-feedback"><?= e($errors['deskripsi'] ?? 'Deskripsi wajib diisi.') ?></div>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold" for="fasilitas">Fasilitas</label>
            <input class="<?= kelas($errors, 'fasilitas') ?>" id="fasilitas" name="fasilitas" value="<?= e($form['fasilitas']) ?>" maxlength="255" required>
            <div class="form-text">Pisahkan dengan koma, misalnya: Wi-Fi, AC, TV, Sarapan, Brankas</div>
            <div class="invalid-feedback"><?= e($errors['fasilitas'] ?? 'Fasilitas wajib diisi.') ?></div>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold" for="foto">Foto</label>
            <div class="d-flex gap-3 align-items-start">
              <img src="../assets/img/hotel.jpg" alt="" class="thumb thumb-lg d-none" id="pratinjauFoto">
              <div class="flex-grow-1">
                <input type="file" class="<?= kelas($errors, 'foto') ?>" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" data-maks-mb="2" data-pratinjau="pratinjauFoto">
                <div class="form-text">JPG, PNG, atau WEBP, maks. 2 MB. Kosongkan saat mengubah jika foto tidak diganti.</div>
                <div class="invalid-feedback"><?= e($errors['foto'] ?? 'Foto tidak valid.') ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-navy rounded-pill px-3">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
