<?php
/** Layout halaman Masuk/Daftar (foto di kiri, form di kanan). Variabel: $judul. */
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
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="auth-wrap">
  <div class="auth-side">
    <div class="quote">
      <a class="brand text-white" href="index.php"><i class="bi bi-buildings-fill"></i> Stay<span>Ease</span></a>
      <h2 class="fw-bold mt-3">Kamar terbaik di Sidoarjo, tinggal pilih tanggal.</h2>
      <p class="mb-0 opacity-75">Cek ketersediaan, pesan beberapa kamar sekaligus, dan pantau status reservasi dari satu akun.</p>
    </div>
  </div>

  <div class="auth-form">
    <div style="width: 100%; max-width: 400px;">
      <a class="brand d-md-none d-inline-block mb-4" href="index.php"><i class="bi bi-buildings-fill"></i> Stay<span>Ease</span></a>
      <?php tampil_flash(); ?>
