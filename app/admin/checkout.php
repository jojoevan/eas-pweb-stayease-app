<?php
/**
 * Proses check-out seluruh kamar dalam satu reservasi (status Check-in -> Selesai).
 */
require '../config/koneksi.php';
require '../includes/cek_login.php';

wajib_login('admin', '../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('reservasi.php');
}
cek_csrf();

$id      = (int) ($_POST['id'] ?? 0);
$kembali = $_POST['kembali'] ?? 'reservasi.php';
// hanya izinkan kembali ke halaman admin yang dikenal
if (!preg_match('/^(dashboard\.php|reservasi\.php|checkin\.php\?id=\d+)$/', $kembali)) {
    $kembali = 'reservasi.php';
}

$stmt = $koneksi->prepare("UPDATE reservasi SET status = 'selesai', waktu_checkout = NOW() WHERE id = ? AND status = 'checkin'");
$stmt->bind_param('i', $id);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    $q = $koneksi->prepare('SELECT kode FROM reservasi WHERE id = ?');
    $q->bind_param('i', $id);
    $q->execute();
    set_flash('success', 'Check-out <strong>' . e($q->get_result()->fetch_column()) . '</strong> berhasil. Kamar kembali kosong.');
} else {
    set_flash('danger', 'Check-out hanya bisa diproses untuk reservasi berstatus Check-in.');
}
redirect($kembali);
