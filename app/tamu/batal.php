<?php
/**
 * Tamu membatalkan reservasinya sendiri. Hanya boleh selama status masih Dipesan.
 */
require '../config/koneksi.php';
require '../includes/cek_login.php';

$user = wajib_login('tamu', '../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('reservasi_saya.php');
}
cek_csrf();

$id = (int) ($_POST['id'] ?? 0);

// user_id ikut di WHERE agar tamu tidak bisa membatalkan reservasi milik orang lain
$stmt = $koneksi->prepare("UPDATE reservasi SET status = 'dibatalkan' WHERE id = ? AND user_id = ? AND status = 'dipesan'");
$stmt->bind_param('ii', $id, $user['id']);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    set_flash('success', 'Reservasi berhasil dibatalkan.');
} else {
    set_flash('danger', 'Reservasi tidak bisa dibatalkan. Pembatalan hanya bisa dilakukan selama status masih Dipesan.');
}
redirect('reservasi_saya.php');
