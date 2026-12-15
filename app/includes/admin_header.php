<?php
/**
 * Header + sidebar halaman admin.
 * Variabel yang diharapkan: $judul, $aktif ('dashboard'|'reservasi'|'tipe_kamar'|'kamar'|'tamu'), $admin (user login).
 */
$root  = '../';
$judul = $judul ?? 'Admin';
$aktif = $aktif ?? '';
$menu  = [
    'dashboard'  => ['dashboard.php', 'grid', 'Dashboard'],
    'reservasi'  => ['reservasi.php', 'journal-text', 'Reservasi'],
    'tipe_kamar' => ['tipe_kamar.php', 'tags', 'Tipe Kamar'],
    'kamar'      => ['kamar.php', 'door-closed', 'Kamar'],
    'tamu'       => ['tamu.php', 'people', 'Data Tamu'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - StayEase Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="admin-wrap">
  <aside class="sidebar">
    <div class="d-flex justify-content-between align-items-center mb-md-4 px-2">
      <a class="brand" href="dashboard.php"><i class="bi bi-buildings-fill"></i> Stay<span>Ease</span></a>
      <button class="btn btn-light d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#menuAdmin" aria-label="Menu"><i class="bi bi-list"></i></button>
    </div>
    <nav class="nav flex-column gap-1 collapse d-md-flex mt-3 mt-md-0" id="menuAdmin">
      <?php foreach ($menu as $kunci => [$href, $ikon, $label]): ?>
      <a class="nav-link<?= $aktif === $kunci ? ' active' : '' ?>" href="<?= $href ?>"><i class="bi bi-<?= $ikon ?>"></i> <?= $label ?></a>
      <?php endforeach; ?>
      <a class="nav-link" href="../index.php"><i class="bi bi-house"></i> Lihat Situs</a>
      <hr>
      <a class="nav-link text-danger" href="../logout.php"><i class="bi bi-box-arrow-left"></i> Keluar</a>
    </nav>
  </aside>

  <main class="admin-main">
<?php tampil_flash(); ?>
