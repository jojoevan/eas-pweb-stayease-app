<?php
/**
 * Proteksi halaman: wajib login dan (opsional) wajib role tertentu.
 * Pemakaian: wajib_login('admin', '../');
 */

function user_login(): ?array
{
    return $_SESSION['user'] ?? null;
}

function wajib_login(?string $role, string $root): array
{
    $user = user_login();
    if (!$user) {
        set_flash('warning', 'Silakan masuk terlebih dahulu.');
        redirect($root . 'login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if ($role !== null && $user['role'] !== $role) {
        // admin dilempar ke dashboard, tamu ke beranda
        redirect($root . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php'));
    }
    return $user;
}
