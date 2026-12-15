<?php
require 'config/koneksi.php';

if (!empty($_SESSION['user'])) {
    redirect('index.php');
}

$next   = preg_match('#^/(?![/\\\\])#', $_POST['next'] ?? $_GET['next'] ?? '') ? ($_POST['next'] ?? $_GET['next']) : '';
$data   = ['nama' => '', 'email' => '', 'no_hp' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data['nama']  = trim($_POST['nama'] ?? '');
    $data['email'] = trim($_POST['email'] ?? '');
    $data['no_hp'] = trim($_POST['no_hp'] ?? '');
    $password      = $_POST['password'] ?? '';
    $konfirmasi    = $_POST['konfirmasi'] ?? '';

    // Validasi sisi server (tetap dilakukan walau sudah ada validasi JavaScript)
    if (panjang_teks($data['nama']) < 3 || panjang_teks($data['nama']) > 100) {
        $errors['nama'] = 'Nama 3-100 karakter.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) {
        $errors['email'] = 'Format email tidak valid.';
    }
    if (!preg_match('/^[0-9+\- ]{10,20}$/', $data['no_hp'])) {
        $errors['no_hp'] = 'Nomor HP 10-20 digit (boleh memakai tanda - atau spasi).';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password minimal 8 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors['konfirmasi'] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $cek = $koneksi->prepare('SELECT id FROM users WHERE email = ?');
        $cek->bind_param('s', $data['email']);
        $cek->execute();
        if ($cek->get_result()->fetch_row()) {
            $errors['email'] = 'Email sudah terdaftar. Silakan masuk.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $koneksi->prepare("INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, 'tamu')");
        $stmt->bind_param('ssss', $data['nama'], $data['email'], $data['no_hp'], $hash);
        $stmt->execute();

        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $stmt->insert_id, 'nama' => $data['nama'], 'email' => $data['email'], 'role' => 'tamu'];
        set_flash('success', 'Akun berhasil dibuat. Selamat datang, <strong>' . e($data['nama']) . '</strong>.');
        redirect($next ?: 'index.php');
    }
}

function kelas_input(array $errors, string $kolom): string
{
    return 'form-control' . (isset($errors[$kolom]) ? ' is-invalid' : '');
}

$judul = 'Daftar';
include 'includes/auth_header.php';
?>
      <h1 class="h3 fw-bold mb-1">Daftar Akun Tamu</h1>
      <p class="small-muted mb-4">Sudah punya akun? <a href="login.php<?= $next ? '?next=' . e(urlencode($next)) : '' ?>" class="text-navy fw-semibold">Masuk di sini</a></p>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="mb-3">
          <label for="nama" class="form-label small fw-semibold">Nama lengkap</label>
          <input class="<?= kelas_input($errors, 'nama') ?>" id="nama" name="nama" value="<?= e($data['nama']) ?>" minlength="3" maxlength="100" required>
          <div class="invalid-feedback"><?= e($errors['nama'] ?? 'Nama minimal 3 karakter.') ?></div>
        </div>
        <div class="mb-3">
          <label for="email" class="form-label small fw-semibold">Email</label>
          <input type="email" class="<?= kelas_input($errors, 'email') ?>" id="email" name="email" value="<?= e($data['email']) ?>" maxlength="100" required>
          <div class="invalid-feedback"><?= e($errors['email'] ?? 'Masukkan alamat email yang valid.') ?></div>
        </div>
        <div class="mb-3">
          <label for="no_hp" class="form-label small fw-semibold">Nomor HP</label>
          <input type="tel" class="<?= kelas_input($errors, 'no_hp') ?>" id="no_hp" name="no_hp" value="<?= e($data['no_hp']) ?>" pattern="[0-9+\- ]{10,20}" placeholder="08xx-xxxx-xxxx" required>
          <div class="invalid-feedback"><?= e($errors['no_hp'] ?? 'Nomor HP 10-20 digit.') ?></div>
        </div>
        <div class="row g-3 mb-2">
          <div class="col-sm-6">
            <label for="password" class="form-label small fw-semibold">Password</label>
            <input type="password" class="<?= kelas_input($errors, 'password') ?>" id="password" name="password" minlength="8" required data-password>
            <div class="invalid-feedback"><?= e($errors['password'] ?? 'Minimal 8 karakter.') ?></div>
          </div>
          <div class="col-sm-6">
            <label for="konfirmasi" class="form-label small fw-semibold">Ulangi password</label>
            <input type="password" class="<?= kelas_input($errors, 'konfirmasi') ?>" id="konfirmasi" name="konfirmasi" required data-password data-sama-dengan="password">
            <div class="invalid-feedback"><?= e($errors['konfirmasi'] ?? 'Password tidak sama.') ?></div>
          </div>
        </div>
        <div class="form-check mb-4">
          <input class="form-check-input js-lihat-password" type="checkbox" id="lihat">
          <label class="form-check-label small" for="lihat">Tampilkan password</label>
        </div>
        <button class="btn btn-navy w-100 py-2 rounded-3 fw-semibold">Daftar</button>
      </form>
<?php include 'includes/auth_footer.php'; ?>
