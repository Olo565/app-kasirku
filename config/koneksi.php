<?php
/**
 * Koneksi database — Kasirku
 * Sesuaikan DB_HOST / DB_NAME / DB_USER / DB_PASS dengan pengaturan
 * Laragon / XAMPP di komputermu. Default Laragon: user "root", password kosong.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'kasirku_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage() .
        '<br>Pastikan database "kasirku_db" sudah dibuat dan Laragon/MySQL sedang berjalan.');
}
