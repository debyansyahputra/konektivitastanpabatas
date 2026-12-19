<?php
// Teknisi hanya dapat membuka Dashboard, Tiket, dan Laporan.
$role = 'teknisi';
$basePath = '../';
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard', 'tiket', 'laporan'];

// Batasi halaman berdasarkan role sebelum konten ditampilkan.
if (!in_array($page, $allowed, true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

require __DIR__ . '/../includes/app.php';
