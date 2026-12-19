<?php
// Halaman utama khusus Teknisi, mengikuti pemisahan role pada SIAKAD.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Jika sesi login tidak ada, kembali ke form login di folder utama.
if (empty($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}
require_role(['teknisi']);
require __DIR__ . '/route.php';
