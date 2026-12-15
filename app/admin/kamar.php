<?php
require '../config/koneksi.php';
require '../includes/cek_login.php';

$admin = wajib_login('admin', '../');

$tipe_list = $koneksi->query('SELECT id, nama FROM tipe_kamar ORDER BY harga_per_malam')->fetch_all(MYSQLI_ASSOC);
$form   = ['id' => '', 'nomor' => '', 'lantai' => '', 'tipe_kamar_id' => '', 'status' => 'aktif'];
$errors = [];

// ---------------------------------------------------------------
// Aksi POST: simpan (tambah/ubah) dan hapus
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $q = $koneksi->prepare('SELECT nomor FROM kamar WHERE id = ?');
        $q->bind_param('i', $id);
        $q->execute();
        $nomor = $q->get_result()->fetch_column();
        try {
            $stmt = $koneksi->prepare('DELETE FROM kamar WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if ($nomor !== false) {
                set_flash('success', 'Kamar <strong>' . e($nomor) . '</strong> dihapus.');
            }
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1451) {
                throw $ex;
            }
            set_flash('danger', 'Kamar <strong>' . e($nomor) . '</strong> tidak bisa dihapus karena sudah pernah ditempati. Ubah statusnya menjadi Perbaikan jika kamar tidak bisa dipakai.');
        }
        redirect('kamar.php?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'tipe', 'status', 'hal']))));
    }

    if ($aksi === 'simpan') {
        foreach ($form as $k => $_) {
            $form[$k] = trim($_POST[$k] ?? '');
        }
        $id = (int) $form['id'];

        if (!preg_match('/^[0-9A-Za-z-]{1,10}$/', $form['nomor'])) {
            $errors['nomor'] = 'Nomor kamar 1-10 karakter (huruf, angka, atau -).';
        }
        $lantai = filter_var($form['lantai'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
        if ($lantai === false) {
            $errors['lantai'] = 'Lantai berupa angka 1-50.';
        }
        $tipe_id = (int) $form['tipe_kamar_id'];
        if (!in_array($tipe_id, array_map('intval', array_column($tipe_list, 'id')), true)) {
            $errors['tipe_kamar_id'] = 'Pilih tipe kamar.';
        }
        if (!in_array($form['status'], ['aktif', 'perbaikan'], true)) {
            $errors['status'] = 'Status tidak valid.';
        }

        if (!$errors) {
            try {
                if ($id) {
                    $stmt = $koneksi->prepare('UPDATE kamar SET nomor = ?, lantai = ?, tipe_kamar_id = ?, status = ? WHERE id = ?');
                    $stmt->bind_param('siisi', $form['nomor'], $lantai, $tipe_id, $form['status'], $id);
                    $stmt->execute();
                    set_flash('success', 'Kamar <strong>' . e($form['nomor']) . '</strong> diperbarui.');
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO kamar (nomor, lantai, tipe_kamar_id, status) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('siis', $form['nomor'], $lantai, $tipe_id, $form['status']);
                    $stmt->execute();
                    set_flash('success', 'Kamar <strong>' . e($form['nomor']) . '</strong> ditambahkan.');
                }
                redirect('kamar.php');
            } catch (mysqli_sql_exception $ex) {
                if ($ex->getCode() !== 1062) {
                    throw $ex;
                }
                $errors['nomor'] = 'Nomor kamar ' . $form['nomor'] . ' sudah ada.';
            }
        }
    }
}

// ---------------------------------------------------------------
// Daftar + pencarian + filter + halaman
// ---------------------------------------------------------------
$q        = trim($_GET['q'] ?? '');
$f_tipe   = (int) ($_GET['tipe'] ?? 0);
$f_status = in_array($_GET['status'] ?? '', ['aktif', 'perbaikan'], true) ? $_GET['status'] : '';
$halaman  = max(1, (int) ($_GET['hal'] ?? 1));
$per      = 10;

$where  = ['k.nomor LIKE ?'];
$tipe   = 's';
$params = ['%' . $q . '%'];
if ($f_tipe) {
    $where[] = 'k.tipe_kamar_id = ?';
    $tipe .= 'i';
    $params[] = $f_tipe;
}
if ($f_status) {
    $where[] = 'k.status = ?';
    $tipe .= 's';
    $params[] = $f_status;
}
$sql_where = 'WHERE ' . implode(' AND ', $where);

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM kamar k $sql_where");
$stmt->bind_param($tipe, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_column();

$offset = ($halaman - 1) * $per;
// Kolom "terisi_oleh" = kode reservasi berstatus Check-in yang sedang memakai kamar ini
$stmt = $koneksi->prepare("SELECT k.*, t.nama AS tipe,
                             (SELECT r.kode FROM reservasi_kamar rk JOIN reservasi r ON r.id = rk.reservasi_id
                               WHERE rk.kamar_id = k.id AND r.status = 'checkin' LIMIT 1) AS terisi_oleh
                           FROM kamar k JOIN tipe_kamar t ON t.id = k.tipe_kamar_id
                           $sql_where ORDER BY k.nomor LIMIT ? OFFSET ?");
$stmt->bind_param($tipe . 'ii', ...[...$params, $per, $offset]);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$jumlah_semua  = (int) $koneksi->query('SELECT COUNT(*) FROM kamar')->fetch_column();
$jumlah_lantai = (int) $koneksi->query('SELECT COUNT(DISTINCT lantai) FROM kamar')->fetch_column();

function kelas(array $errors, string $k, string $dasar = 'form-control'): string
{
    return $dasar . (isset($errors[$k]) ? ' is-invalid' : '');
}

$judul = 'Kamar';
$aktif = 'kamar';
include '../includes/admin_header.php';
$filter_aktif = $q || $f_tipe || $f_status;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="mb-0">Kamar</h1>
    <p class="small-muted mb-0"><?= $jumlah_semua ?> kamar di <?= $jumlah_lantai ?> lantai</p>
  </div>
  <button class="btn btn-navy rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#formKamar" data-isi="{}"><i class="bi bi-plus-lg"></i> Tambah Kamar</button>
</div>

<div class="panel p-0 overflow-hidden">
  <form class="d-flex flex-wrap gap-2 p-3" method="get">
    <div class="search-wrap flex-grow-1" style="max-width: 320px;">
      <i class="bi bi-search"></i>
      <input class="form-control search-input" name="q" value="<?= e($q) ?>" placeholder="Cari nomor kamar..." aria-label="Cari nomor kamar">
    </div>
    <select name="tipe" class="form-select w-auto rounded-pill js-auto-submit-el" aria-label="Filter tipe">
      <option value="">Semua tipe</option>
      <?php foreach ($tipe_list as $t): ?>
      <option value="<?= (int) $t['id'] ?>"<?= $f_tipe === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['nama']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-select w-auto rounded-pill js-auto-submit-el" aria-label="Filter status">
      <option value="">Semua status</option>
      <option value="aktif"<?= $f_status === 'aktif' ? ' selected' : '' ?>>Aktif</option>
      <option value="perbaikan"<?= $f_status === 'perbaikan' ? ' selected' : '' ?>>Perbaikan</option>
    </select>
    <button class="btn btn-navy rounded-pill px-3">Cari</button>
    <?php if ($filter_aktif): ?><a href="kamar.php" class="btn btn-light rounded-pill px-3">Reset</a><?php endif; ?>
  </form>
  <div class="table-responsive">
    <table class="table table-se">
      <thead><tr><th>No. Kamar</th><th>Lantai</th><th>Tipe Kamar</th><th>Status</th><th>Hari ini</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($daftar as $k):
          $isi = json_encode(array_intersect_key($k, $form));
      ?>
        <tr>
          <td class="fw-bold"><?= e($k['nomor']) ?></td>
          <td><?= (int) $k['lantai'] ?></td>
          <td><?= e($k['tipe']) ?></td>
          <td><?= badge_kamar($k['status']) ?></td>
          <td>
            <?php if ($k['status'] === 'perbaikan'): ?><span class="small-muted">-</span>
            <?php elseif ($k['terisi_oleh']): ?><span class="text-navy fw-semibold">Terisi</span> <span class="small-muted"><?= e($k['terisi_oleh']) ?></span>
            <?php else: ?><span class="small-muted">Kosong</span><?php endif; ?>
          </td>
          <td class="text-end">
            <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#formKamar" data-isi="<?= e($isi) ?>" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></button>
            <form method="post" class="d-inline" data-konfirmasi="Hapus kamar <?= e($k['nomor']) ?>?">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
              <button class="btn btn-sm btn-light text-danger" title="Hapus" aria-label="Hapus"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?>
        <tr><td colspan="6" class="text-center small-muted py-4">Tidak ada kamar yang cocok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 small-muted">
    <span>Menampilkan <?= count($daftar) ?> dari <?= $total ?> kamar</span>
    <?= paginasi($total, $per, $halaman, ['q' => $q, 'tipe' => $f_tipe ?: '', 'status' => $f_status]) ?>
  </div>
</div>

<!-- Modal Tambah/Ubah Kamar -->
<div class="modal fade" id="formKamar" tabindex="-1" aria-labelledby="judulFormKamar" <?= $errors ? 'data-buka-otomatis' : '' ?>>
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content rounded-4 needs-validation" method="post" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= e($form['id']) ?>">
      <div class="modal-header border-0">
        <h2 class="modal-title h5 fw-bold" id="judulFormKamar" data-judul-tambah="Tambah Kamar" data-judul-ubah="Ubah Kamar"><?= $form['id'] ? 'Ubah' : 'Tambah' ?> Kamar</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body pt-0">
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label small fw-semibold" for="nomor">Nomor kamar</label>
            <input class="<?= kelas($errors, 'nomor') ?>" id="nomor" name="nomor" value="<?= e($form['nomor']) ?>" pattern="[0-9A-Za-z\-]{1,10}" placeholder="Contoh: 209" required>
            <div class="invalid-feedback"><?= e($errors['nomor'] ?? 'Nomor kamar wajib diisi (huruf/angka).') ?></div>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold" for="lantai">Lantai</label>
            <input type="number" class="<?= kelas($errors, 'lantai') ?>" id="lantai" name="lantai" value="<?= e($form['lantai']) ?>" min="1" max="50" required>
            <div class="invalid-feedback"><?= e($errors['lantai'] ?? 'Lantai 1-50.') ?></div>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold" for="tipe_kamar_id">Tipe kamar</label>
            <select class="<?= kelas($errors, 'tipe_kamar_id', 'form-select') ?>" id="tipe_kamar_id" name="tipe_kamar_id" required>
              <option value="">Pilih tipe kamar</option>
              <?php foreach ($tipe_list as $t): ?>
              <option value="<?= (int) $t['id'] ?>"<?= (string) $t['id'] === $form['tipe_kamar_id'] ? ' selected' : '' ?>><?= e($t['nama']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback"><?= e($errors['tipe_kamar_id'] ?? 'Pilih tipe kamar.') ?></div>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold" for="status">Status</label>
            <select class="<?= kelas($errors, 'status', 'form-select') ?>" id="status" name="status">
              <option value="aktif"<?= $form['status'] === 'aktif' ? ' selected' : '' ?>>Aktif</option>
              <option value="perbaikan"<?= $form['status'] === 'perbaikan' ? ' selected' : '' ?>>Perbaikan</option>
            </select>
            <div class="form-text">Kamar Perbaikan tidak dihitung dalam ketersediaan.</div>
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
