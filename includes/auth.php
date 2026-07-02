<?php
/**
 * Penjaga sesi login. Sertakan file ini di baris paling atas
 * setiap halaman yang butuh login (setelah koneksi.php & fungsi.php).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cek_login() {
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

function cek_admin() {
    cek_login();
    if ($_SESSION['role'] !== 'admin') {
        pesan_flash('gagal', 'Halaman ini khusus untuk admin.');
        redirect('dashboard.php');
    }
}

function user_sekarang() {
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'nama'  => $_SESSION['nama'] ?? '',
        'role'  => $_SESSION['role'] ?? '',
    ];
}
