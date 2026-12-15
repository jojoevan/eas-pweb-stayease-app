<?php
/**
 * Header + navbar halaman tamu/publik.
 * Variabel yang diharapkan: $root ('' atau '../'), $judul, $aktif ('beranda'|'ketersediaan'|'reservasi_saya').
 */
$root  = $root  ?? '';
$judul = $judul ?? 'StayEase Hotel';
$aktif = $aktif ?? '';
$u     = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - StayEase Hotel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="<?= $root ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-md navbar-se py-3">
  <div class="container">
    <a class="brand" href="<?= $root ?>index.php"><i class="bi bi-buildings-fill"></i> Stay<span>Ease</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav mx-auto gap-md-3">
        <li class="nav-item"><a class="nav-link<?= $aktif === 'beranda' ? ' active' : '' ?>" href="<?= $root ?>index.php">Beranda</a></li>
        <li class="nav-item"><a class="nav-link<?= $aktif === 'ketersediaan' ? ' active' : '' ?>" href="<?= $root ?>ketersediaan.php">Cek Ketersediaan</a></li>
        <?php if (!$u || $u['role'] === 'tamu'): ?>
        <li class="nav-item"><a class="nav-link<?= $aktif === 'reservasi_saya' ? ' active' : '' ?>" href="<?= $root ?>tamu/reservasi_saya.php">Reservasi Saya</a></li>
        <?php else: ?>
        <li class="nav-item"><a class="nav-link" href="<?= $root ?>admin/dashboard.php">Dashboard Admin</a></li>
        <?php endif; ?>
      </ul>
      <?php if ($u): ?>
        <div class="dropdown mt-2 mt-md-0">
          <button class="user-pill bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span><?= e($u['nama']) ?></span><span class="avatar"><?= e(inisial($u['nama'])) ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <?php if ($u['role'] === 'tamu'): ?>
            <li><a class="dropdown-item" href="<?= $root ?>tamu/reservasi_saya.php"><i class="bi bi-journal-text me-2"></i>Reservasi Saya</a></li>
            <?php else: ?>
            <li><a class="dropdown-item" href="<?= $root ?>admin/dashboard.php"><i class="bi bi-grid me-2"></i>Dashboard Admin</a></li>
            <?php endif; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= $root ?>logout.php"><i class="bi bi-box-arrow-left me-2"></i>Keluar</a></li>
          </ul>
        </div>
      <?php else: ?>
        <div class="d-flex gap-2 mt-2 mt-md-0">
          <a href="<?= $root ?>login.php" class="btn btn-outline-secondary rounded-pill px-3">Masuk</a>
          <a href="<?= $root ?>daftar.php" class="btn btn-navy rounded-pill px-3">Daftar</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container py-4">
<?php tampil_flash(); ?>
