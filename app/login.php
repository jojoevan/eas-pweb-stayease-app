<?php
require 'config/koneksi.php';

/** Hanya izinkan redirect ke path lokal (mencegah open redirect). */
function next_aman(string $next): string
{
    return preg_match('#^/(?![/\\\\])#', $next) ? $next : '';
}

$next = next_aman($_POST['next'] ?? $_GET['next'] ?? '');

if (!empty($_SESSION['user'])) {
    redirect($_SESSION['user']['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $koneksi->prepare('SELECT id, nama, email, password, role FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int) $user['id'],
                'nama'  => $user['nama'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            set_flash('success', 'Selamat datang, <strong>' . e($user['nama']) . '</strong>.');
            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            }
            redirect($next ?: 'index.php');
        }
        $error = 'Email atau password salah.';
    }
}

$judul = 'Masuk';
include 'includes/auth_header.php';
?>
      <h1 class="h3 fw-bold mb-1">Masuk</h1>
      <p class="small-muted mb-4">Belum punya akun? <a href="daftar.php<?= $next ? '?next=' . e(urlencode($next)) : '' ?>" class="text-navy fw-semibold">Daftar di sini</a></p>

      <?php if ($error): ?>
        <div class="alert alert-danger rounded-3 py-2 small"><i class="bi bi-exclamation-triangle"></i> <?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="mb-3">
          <label for="email" class="form-label small fw-semibold">Email</label>
          <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@contoh.com" required autofocus>
          <div class="invalid-feedback">Masukkan alamat email yang valid.</div>
        </div>
        <div class="mb-2">
          <label for="password" class="form-label small fw-semibold">Password</label>
          <input type="password" class="form-control" id="password" name="password" minlength="8" required data-password>
          <div class="invalid-feedback">Password minimal 8 karakter.</div>
        </div>
        <div class="form-check mb-4">
          <input class="form-check-input js-lihat-password" type="checkbox" id="lihat">
          <label class="form-check-label small" for="lihat">Tampilkan password</label>
        </div>
        <button class="btn btn-navy w-100 py-2 rounded-3 fw-semibold">Masuk</button>
      </form>

      <p class="small-muted text-center mt-4 mb-0">Admin dan tamu masuk dari halaman yang sama.</p>
<?php include 'includes/auth_footer.php'; ?>
