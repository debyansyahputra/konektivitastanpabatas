<?php
// Pengarah halaman untuk Admin. Daftar fitur Admin ditentukan di sini.
$role = 'admin';
$basePath = '../';
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard', 'pelanggan', 'paket', 'users', 'tiket', 'laporan'];

// Jika alamat halaman tidak dikenal, kembalikan ke Dashboard.
if (!in_array($page, $allowed, true)) {
    $page = 'dashboard';
}

require __DIR__ . '/../includes/app.php';
