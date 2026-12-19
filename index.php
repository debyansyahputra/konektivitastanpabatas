<?php
require_once 'config.php';
require_once 'includes/functions.php';

require_login();

$user = $_SESSION['user'];
$role = $user['role'];

$page = $_GET['page'] ?? 'dashboard';

if ($role === 'teknisi' && !in_array($page, ['dashboard', 'tiket', 'laporan'], true)) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$allowed = ['dashboard', 'pelanggan', 'paket', 'users', 'tiket', 'laporan'];

if (!in_array($page, $allowed, true)) {
    $page = 'dashboard';
}

function go(string $page): never {
    redirect('index.php?page=' . $page);
}

function postv(string $key): string {
    return trim((string)($_POST[$key] ?? ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {

        // SIMPAN PELANGGAN
        if ($action === 'save_pelanggan' && $role === 'admin') {
            $id = (int)($_POST['id'] ?? 0);

            $data = [
                postv('nama'),
                postv('no_hp'),
                postv('alamat'),
                postv('username_pppoe') ?: null,
                (int)($_POST['paket_id'] ?? 0) ?: null,
                postv('status_pembayaran'),
                postv('status_layanan')
            ];

            if ($id) {
                $q = $pdo->prepare("
                    UPDATE pelanggan
                    SET nama=?, no_hp=?, alamat=?, username_pppoe=?,
                    paket_id=?, status_pembayaran=?, status_layanan=?
                    WHERE id=?
                ");
                $q->execute([...$data, $id]);
            } else {
                $q = $pdo->prepare("
                    INSERT INTO pelanggan
                    (nama, no_hp, alamat, username_pppoe, paket_id,
                    status_pembayaran, status_layanan)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $q->execute($data);
            }

            flash('Data pelanggan berhasil disimpan.');
            go('pelanggan');
        }

        // HAPUS PELANGGAN
        if ($action === 'delete_pelanggan' && $role === 'admin') {
            $pdo->prepare("DELETE FROM pelanggan WHERE id=?")
                ->execute([(int)$_POST['id']]);

            flash('Pelanggan dihapus.');
            go('pelanggan');
        }

        // SIMPAN PAKET INTERNET
        if ($action === 'save_paket' && $role === 'admin') {
            $id = (int)($_POST['id'] ?? 0);

            $d = [
                postv('nama_paket'),
                postv('kecepatan'),
                (float)($_POST['harga'] ?? 0),
                postv('keterangan')
            ];

            if ($id) {
                $pdo->prepare("
                    UPDATE paket
                    SET nama_paket=?, kecepatan=?, harga=?, keterangan=?
                    WHERE id=?
                ")->execute([...$d, $id]);
            } else {
                $pdo->prepare("
                    INSERT INTO paket
                    (nama_paket, kecepatan, harga, keterangan)
                    VALUES (?, ?, ?, ?)
                ")->execute($d);
            }

            flash('Paket berhasil disimpan.');
            go('paket');
        }

        // HAPUS PAKET
        if ($action === 'delete_paket' && $role === 'admin') {
            $pdo->prepare("DELETE FROM paket WHERE id=?")
                ->execute([(int)$_POST['id']]);

            flash('Paket dihapus.');
            go('paket');
        }

        // SIMPAN AKUN ADMIN / TEKNISI
        if ($action === 'save_user' && $role === 'admin') {
            $id = (int)($_POST['id'] ?? 0);
            $nama = postv('nama');
            $username = postv('username');
            $pass = $_POST['password'] ?? '';
            $r = postv('role');
            $status = postv('status');

            if ($id) {
                if ($pass !== '') {
                    $pdo->prepare("
                        UPDATE users
                        SET nama=?, username=?, password=?, role=?, status=?
                        WHERE id=?
                    ")->execute([
                        $nama,
                        $username,
                        password_hash($pass, PASSWORD_DEFAULT),
                        $r,
                        $status,
                        $id
                    ]);
                } else {
                    $pdo->prepare("
                        UPDATE users
                        SET nama=?, username=?, role=?, status=?
                        WHERE id=?
                    ")->execute([
                        $nama,
                        $username,
                        $r,
                        $status,
                        $id
                    ]);
                }
            } else {
                if ($pass === '') {
                    throw new Exception('Password wajib diisi untuk akun baru.');
                }

                $pdo->prepare("
                    INSERT INTO users
                    (nama, username, password, role, status)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    $nama,
                    $username,
                    password_hash($pass, PASSWORD_DEFAULT),
                    $r,
                    $status
                ]);
            }

            flash('Akun berhasil disimpan.');
            go('users');
        }

        // HAPUS AKUN
        if ($action === 'delete_user' && $role === 'admin') {
            $id = (int)$_POST['id'];

            if ($id === (int)$user['id']) {
                throw new Exception('Akun yang sedang digunakan tidak dapat dihapus.');
            }

            $pdo->prepare("DELETE FROM users WHERE id=?")
                ->execute([$id]);

            flash('Akun dihapus.');
            go('users');
        }

        // BUAT TIKET GANGGUAN
        if ($action === 'save_tiket' && $role === 'admin') {
            $pdo->prepare("
                INSERT INTO tiket (pelanggan_id, keluhan, status)
                VALUES (?, ?, 'baru')
            ")->execute([
                (int)$_POST['pelanggan_id'],
                postv('keluhan')
            ]);

            flash('Tiket gangguan dibuat.');
            go('tiket');
        }

        // TEKNISI MENGAMBIL TIKET
        if ($action === 'take_ticket' && $role === 'teknisi') {
            $q = $pdo->prepare("
                UPDATE tiket
                SET teknisi_id=?, status='diproses'
                WHERE id=? AND status='baru' AND teknisi_id IS NULL
            ");

            $q->execute([
                (int)$user['id'],
                (int)$_POST['id']
            ]);

            flash(
                $q->rowCount()
                    ? 'Tiket berhasil diambil.'
                    : 'Tiket sudah diambil teknisi lain.',
                $q->rowCount() ? 'success' : 'warning'
            );

            go('tiket');
        }

        // TEKNISI MENYELESAIKAN TIKET
        if ($action === 'finish_ticket' && $role === 'teknisi') {
            $q = $pdo->prepare("
                UPDATE tiket
                SET status='selesai', catatan_teknisi=?
                WHERE id=? AND teknisi_id=? AND status='diproses'
            ");

            $q->execute([
                postv('catatan_teknisi'),
                (int)$_POST['id'],
                (int)$user['id']
            ]);

            flash('Tiket ditandai selesai.');
            go('tiket');
        }

    } catch (Throwable $ex) {
        flash('Tidak dapat menyimpan data: ' . $ex->getMessage(), 'danger');
        go($page);
    }
}

$flash = take_flash();

function badge_status(string $s): string {
    $map = [
        'aktif' => 'success',
        'online' => 'success',
        'lunas' => 'success',
        'selesai' => 'success',
        'baru' => 'warning',
        'belum_lunas' => 'danger',
        'offline' => 'danger',
        'isolir' => 'warning',
        'diproses' => 'info',
        'maintenance' => 'warning',
        'nonaktif' => 'secondary'
    ];

    return '<span class="badge text-bg-' .
        ($map[$s] ?? 'secondary') . '">' .
        e(str_replace('_', ' ', $s)) .
        '</span>';
}

function money($v): string {
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

function page_title($p): string {
    return [
        'dashboard' => 'Dashboard',
        'pelanggan' => 'Data Pelanggan',
        'paket' => 'Paket Internet',
        'users' => 'Manajemen Pengguna',
        'tiket' => 'Tiket Gangguan',
        'laporan' => 'Laporan & Riwayat'
    ][$p] ?? 'Dashboard';
}
?>

<!doctype html>
<html lang="id">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= e(page_title($page)) ?> | WiFi Management</title>

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet" href="assets/css/adminlte.min.css">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
.content-wrapper {
    min-height: calc(100vh - 114px);
}

.table td,
.table th {
    vertical-align: middle;
}

.brand-link {
    font-weight: 700;
}

.small-box {
    border-radius: .5rem;
}
</style>
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">

<div class="app-wrapper">

<!-- NAVBAR -->
<nav class="app-header navbar navbar-expand bg-body">

<ul class="navbar-nav">
<li class="nav-item">
<a class="nav-link" data-lte-toggle="sidebar" href="#">
<i class="bi bi-list"></i>
</a>
</li>

<li class="nav-item d-none d-md-block">
<span class="nav-link"><?= e(page_title($page)) ?></span>
</li>
</ul>

<ul class="navbar-nav ms-auto">

<li class="nav-item">
<span class="nav-link">
<i class="bi bi-person-circle me-1"></i>
<?= e($user['nama']) ?> (<?= e($role) ?>)
</span>
</li>

<li class="nav-item">
<a class="nav-link text-danger" href="logout.php">
<i class="bi bi-box-arrow-right"></i> Keluar
</a>
</li>

</ul>
</nav>

<!-- SIDEBAR -->
<aside class="app-sidebar bg-dark shadow" data-bs-theme="dark">

<div class="sidebar-brand">
<a href="index.php" class="brand-link text-decoration-none">
<span class="brand-text">WiFi Management</span>
</a>
</div>

<div class="sidebar-wrapper">

<nav class="mt-2">

<ul class="nav sidebar-menu flex-column"
data-lte-toggle="treeview" role="menu">

<li class="nav-item">
<a href="index.php?page=dashboard"
class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>">
<i class="nav-icon bi bi-speedometer2"></i>
<p>Dashboard</p>
</a>
</li>

<?php if ($role === 'admin'): ?>

<li class="nav-header">MANAJEMEN DATA</li>

<?php
foreach ([
    'pelanggan' => ['people', 'Pelanggan'],
    'paket' => ['wifi', 'Paket Internet'],
    'users' => ['person-gear', 'Pengguna']
] as $k => $v):
?>

<li class="nav-item">
<a href="index.php?page=<?= $k ?>"
class="nav-link <?= $page === $k ? 'active' : '' ?>">

<i class="nav-icon bi bi-<?= $v[0] ?>"></i>
<p><?= $v[1] ?></p>

</a>
</li>

<?php endforeach; endif; ?>

<li class="nav-header">LAYANAN</li>

<li class="nav-item">
<a href="index.php?page=tiket"
class="nav-link <?= $page === 'tiket' ? 'active' : '' ?>">
<i class="nav-icon bi bi-ticket-perforated"></i>
<p>Tiket Gangguan</p>
</a>
</li>

<li class="nav-item">
<a href="index.php?page=laporan"
class="nav-link <?= $page === 'laporan' ? 'active' : '' ?>">
<i class="nav-icon bi bi-clipboard-data"></i>
<p>Laporan</p>
</a>
</li>

</ul>
</nav>
</div>
</aside>

<!-- KONTEN UTAMA -->
<main class="app-main">

<div class="app-content-header">
<div class="container-fluid">

<div class="row">

<div class="col-sm-6">
<h3 class="mb-0"><?= e(page_title($page)) ?></h3>
</div>

<div class="col-sm-6">
<ol class="breadcrumb float-sm-end">
<li class="breadcrumb-item">
<a href="index.php">Home</a>
</li>

<li class="breadcrumb-item active">
<?= e(page_title($page)) ?>
</li>
</ol>
</div>

</div>
</div>
</div>

<div class="app-content">
<div class="container-fluid">

<?php if ($flash): ?>
<div class="alert alert-<?= e($flash['type']) ?> alert-dismissible">
<?= e($flash['message']) ?>
<button class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>


<!-- DASHBOARD -->
<?php if ($page === 'dashboard'):

$counts = [];

foreach (['pelanggan' => 'Pelanggan', 'users' => 'Pengguna', 'tiket' => 'Total Tiket'] as $t => $label) {
    $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn();
}

$open = (int)$pdo->query("
    SELECT COUNT(*) FROM tiket
    WHERE status IN ('baru', 'diproses')
")->fetchColumn();

?>

<div class="row">

<?php foreach ([
    ['Pelanggan', $counts['pelanggan'], 'people', 'primary', 'pelanggan'],
    ['Pengguna', $counts['users'], 'person-badge', 'success', 'users'],
    ['Total Tiket', $counts['tiket'], 'ticket-perforated', 'info', 'tiket'],
    ['Tiket Aktif', $open, 'clipboard-check', 'danger', 'tiket']
] as $c): ?>

<div class="col-lg-3 col-6">

<div class="small-box text-bg-<?= $c[3] ?>">

<div class="inner">
<h3><?= $c[1] ?></h3>
<p><?= $c[0] ?></p>
</div>

<i class="small-box-icon bi bi-<?= $c[2] ?>"></i>

<a href="index.php?page=<?= $c[4] ?>"
class="small-box-footer link-light link-underline-opacity-0">
Lihat detail <i class="bi bi-arrow-right"></i>
</a>

</div>
</div>

<?php endforeach; ?>

</div>

<div class="row">

<div class="col-lg-7">

<div class="card">

<div class="card-header">
<h3 class="card-title">Tiket Terbaru</h3>
</div>

<div class="card-body table-responsive">

<table class="table table-hover">

<thead>
<tr>
<th>#</th>
<th>Pelanggan</th>
<th>Status</th>
<th>Tanggal</th>
</tr>
</thead>

<tbody>

<?php
$rows = $pdo->query("
    SELECT t.id, t.status, t.created_at, p.nama
    FROM tiket t
    JOIN pelanggan p ON p.id = t.pelanggan_id
    ORDER BY t.id DESC
    LIMIT 6
")->fetchAll();

foreach ($rows as $r):
?>

<tr>
<td><?= $r['id'] ?></td>
<td><?= e($r['nama']) ?></td>
<td><?= badge_status($r['status']) ?></td>
<td><?= e($r['created_at']) ?></td>
</tr>

<?php endforeach; ?>

<?php if (!$rows): ?>
<tr>
<td colspan="4" class="text-center text-secondary">
Belum ada tiket.
</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>
</div>
</div>

<div class="col-lg-5">

<div class="card">

<div class="card-header">
<h3 class="card-title">Informasi Sistem</h3>
</div>

<div class="card-body">

<p>
<i class="bi bi-check-circle text-success me-2"></i>
Database terhubung
</p>

<p>
<i class="bi bi-shield-check text-success me-2"></i>
Login berbasis session dan role
</p>

<p>
<i class="bi bi-layout-sidebar text-primary me-2"></i>
Template AdminLTE
</p>

<small class="text-secondary">
Project pemrograman web untuk pengelolaan pelanggan dan tiket gangguan.
</small>

</div>
</div>
</div>
</div>




<!-- DATA PELANGGAN -->
<?php elseif ($page === 'pelanggan' && $role === 'admin'):

$edit = null;

if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM pelanggan WHERE id=?");
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

$rows = $pdo->query("
    SELECT p.*, k.nama_paket
    FROM pelanggan p
    LEFT JOIN paket k ON k.id = p.paket_id
    ORDER BY p.id DESC
")->fetchAll();

?>

<div class="card">

<div class="card-header">
<h3 class="card-title">
<?= $edit ? 'Edit' : 'Tambah' ?> Pelanggan
</h3>
</div>

<div class="card-body">

<form method="post" class="row g-3">

<input type="hidden" name="action" value="save_pelanggan">
<input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

<div class="col-md-4">
<label class="form-label">Nama</label>
<input class="form-control" name="nama" required
value="<?= e($edit['nama'] ?? '') ?>">
</div>

<div class="col-md-4">
<label class="form-label">No. HP</label>
<input class="form-control" name="no_hp"
value="<?= e($edit['no_hp'] ?? '') ?>">
</div>

<div class="col-md-4">
<label class="form-label">Username PPPoE</label>
<input class="form-control" name="username_pppoe"
value="<?= e($edit['username_pppoe'] ?? '') ?>">
</div>

<div class="col-md-4">
<label class="form-label">Paket</label>

<select class="form-select" name="paket_id">

<option value="">- Pilih paket -</option>

<?php foreach ($pdo->query("SELECT * FROM paket") as $k): ?>

<option value="<?= $k['id'] ?>"
<?= ($edit['paket_id'] ?? '') == $k['id'] ? 'selected' : '' ?>>

<?= e($k['nama_paket']) ?>

</option>

<?php endforeach; ?>

</select>
</div>

<div class="col-md-4">
<label class="form-label">Pembayaran</label>

<select class="form-select" name="status_pembayaran">

<option value="lunas"
<?= ($edit['status_pembayaran'] ?? '') === 'lunas' ? 'selected' : '' ?>>
Lunas
</option>

<option value="belum_lunas"
<?= ($edit['status_pembayaran'] ?? 'belum_lunas') === 'belum_lunas' ? 'selected' : '' ?>>
Belum lunas
</option>

</select>
</div>

<div class="col-md-4">
<label class="form-label">Status layanan</label>

<select class="form-select" name="status_layanan">

<?php foreach (['aktif', 'isolir', 'nonaktif'] as $s): ?>

<option value="<?= $s ?>"
<?= ($edit['status_layanan'] ?? 'aktif') === $s ? 'selected' : '' ?>>

<?= $s ?>

</option>

<?php endforeach; ?>

</select>
</div>

<div class="col-12">
<label class="form-label">Alamat</label>
<textarea class="form-control" name="alamat"><?= e($edit['alamat'] ?? '') ?></textarea>
</div>

<div class="col-12">

<button class="btn btn-primary">Simpan</button>

<a class="btn btn-secondary" href="index.php?page=pelanggan">
Reset
</a>

</div>

</form>
</div>
</div>

<div class="card">

<div class="card-header">
<h3 class="card-title">Daftar Pelanggan</h3>
</div>

<div class="card-body table-responsive">

<table class="table table-bordered table-striped">

<thead>
<tr>
<th>Nama</th>
<th>HP</th>
<th>PPPoE</th>
<th>Paket</th>
<th>Pembayaran</th>
<th>Layanan</th>
<th>Aksi</th>
</tr>
</thead>

<tbody>

<?php foreach ($rows as $r): ?>

<tr>

<td><?= e($r['nama']) ?></td>
<td><?= e($r['no_hp']) ?></td>
<td><?= e($r['username_pppoe']) ?></td>
<td><?= e($r['nama_paket']) ?></td>
<td><?= badge_status($r['status_pembayaran']) ?></td>
<td><?= badge_status($r['status_layanan']) ?></td>

<td>

<a class="btn btn-sm btn-warning"
href="index.php?page=pelanggan&edit=<?= $r['id'] ?>">
Edit
</a>

<form class="d-inline" method="post"
onsubmit="return confirm('Hapus pelanggan ini?')">

<input type="hidden" name="action" value="delete_pelanggan">
<input type="hidden" name="id" value="<?= $r['id'] ?>">

<button class="btn btn-sm btn-danger">Hapus</button>

</form>

</td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>


<!-- PAKET INTERNET -->
<?php elseif ($page === 'paket' && $role === 'admin'):

$edit = null;

if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM paket WHERE id=?");
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

?>

<div class="card">

<div class="card-header">
<h3 class="card-title">Form Paket Internet</h3>
</div>

<div class="card-body">

<form method="post" class="row g-3">

<input type="hidden" name="action" value="save_paket">
<input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

<div class="col-md-3">
<label class="form-label">Nama paket</label>
<input class="form-control" name="nama_paket" required
value="<?= e($edit['nama_paket'] ?? '') ?>">
</div>

<div class="col-md-3">
<label class="form-label">Kecepatan</label>
<input class="form-control" name="kecepatan" required
placeholder="20 Mbps"
value="<?= e($edit['kecepatan'] ?? '') ?>">
</div>

<div class="col-md-3">
<label class="form-label">Harga/bulan</label>
<input type="number" min="0" class="form-control"
name="harga" required
value="<?= e($edit['harga'] ?? '') ?>">
</div>

<div class="col-md-3">
<label class="form-label">Keterangan</label>
<input class="form-control" name="keterangan"
value="<?= e($edit['keterangan'] ?? '') ?>">
</div>

<div class="col-12">
<button class="btn btn-primary">Simpan paket</button>
</div>

</form>
</div>
</div>

<div class="card">

<div class="card-header">
<h3 class="card-title">Daftar Paket</h3>
</div>

<div class="card-body table-responsive">

<table class="table table-bordered">

<thead>
<tr>
<th>Nama</th>
<th>Kecepatan</th>
<th>Harga</th>
<th>Keterangan</th>
<th>Aksi</th>
</tr>
</thead>

<tbody>

<?php foreach ($pdo->query("SELECT * FROM paket ORDER BY id DESC") as $r): ?>

<tr>

<td><?= e($r['nama_paket']) ?></td>
<td><?= e($r['kecepatan']) ?></td>
<td><?= money($r['harga']) ?></td>
<td><?= e($r['keterangan']) ?></td>

<td>

<a class="btn btn-sm btn-warning"
href="index.php?page=paket&edit=<?= $r['id'] ?>">
Edit
</a>

<form class="d-inline" method="post"
onsubmit="return confirm('Hapus paket?')">

<input type="hidden" name="action" value="delete_paket">
<input type="hidden" name="id" value="<?= $r['id'] ?>">

<button class="btn btn-sm btn-danger">Hapus</button>

</form>

</td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>


<!-- MANAJEMEN PENGGUNA -->
<?php elseif ($page === 'users' && $role === 'admin'):

$edit = null;

if (isset($_GET['edit'])) {
    $q = $pdo->prepare("
        SELECT id, nama, username, role, status
        FROM users WHERE id=?
    ");
    $q->execute([(int)$_GET['edit']]);
    $edit = $q->fetch();
}

?>

<div class="card">

<div class="card-header">
<h3 class="card-title">Form Akun Admin/Teknisi</h3>
</div>

<div class="card-body">

<form method="post" class="row g-3">

<input type="hidden" name="action" value="save_user">
<input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

<div class="col-md-3">
<label class="form-label">Nama</label>
<input class="form-control" name="nama" required
value="<?= e($edit['nama'] ?? '') ?>">
</div>

<div class="col-md-3">
<label class="form-label">Username</label>
<input class="form-control" name="username" required
value="<?= e($edit['username'] ?? '') ?>">
</div>

<div class="col-md-2">
<label class="form-label">
Password <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?>
</label>
<input type="password" class="form-control"
name="password" <?= $edit ? '' : 'required' ?>>
</div>

<div class="col-md-2">
<label class="form-label">Role</label>

<select class="form-select" name="role">

<option value="admin"
<?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
Admin
</option>

<option value="teknisi"
<?= ($edit['role'] ?? 'teknisi') === 'teknisi' ? 'selected' : '' ?>>
Teknisi
</option>

</select>
</div>

<div class="col-md-2">
<label class="form-label">Status</label>

<select class="form-select" name="status">

<option value="aktif"
<?= ($edit['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>
Aktif
</option>

<option value="nonaktif"
<?= ($edit['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>
Nonaktif
</option>

</select>
</div>

<div class="col-12">
<button class="btn btn-primary">Simpan akun</button>
</div>

</form>
</div>
</div>

<div class="card">

<div class="card-header">
<h3 class="card-title">Daftar Pengguna</h3>
</div>

<div class="card-body table-responsive">

<table class="table table-bordered">

<thead>
<tr>
<th>Nama</th>
<th>Username</th>
<th>Role</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>

<tbody>

<?php foreach ($pdo->query("
    SELECT id, nama, username, role, status
    FROM users ORDER BY id DESC
") as $r): ?>

<tr>

<td><?= e($r['nama']) ?></td>
<td><?= e($r['username']) ?></td>
<td><?= e($r['role']) ?></td>
<td><?= badge_status($r['status']) ?></td>

<td>

<a class="btn btn-sm btn-warning"
href="index.php?page=users&edit=<?= $r['id'] ?>">
Edit
</a>

<form class="d-inline" method="post"
onsubmit="return confirm('Hapus akun?')">

<input type="hidden" name="action" value="delete_user">
<input type="hidden" name="id" value="<?= $r['id'] ?>">

<button class="btn btn-sm btn-danger">Hapus</button>

</form>

</td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>



<!-- TIKET GANGGUAN -->
<?php elseif ($page === 'tiket'):

if ($role === 'admin'):
?>

<div class="card">

<div class="card-header">
<h3 class="card-title">Open Tiket Gangguan</h3>
</div>

<div class="card-body">

<form method="post" class="row g-3">

<input type="hidden" name="action" value="save_tiket">

<div class="col-md-4">
<label class="form-label">Pelanggan</label>

<select class="form-select" name="pelanggan_id" required>

<option value="">Pilih pelanggan</option>

<?php foreach ($pdo->query("
    SELECT id, nama FROM pelanggan ORDER BY nama
") as $p): ?>

<option value="<?= $p['id'] ?>">
<?= e($p['nama']) ?>
</option>

<?php endforeach; ?>

</select>
</div>

<div class="col-md-6">
<label class="form-label">Keluhan</label>
<input class="form-control" name="keluhan" required>
</div>

<div class="col-md-2 d-flex align-items-end">
<button class="btn btn-primary">Buat tiket</button>
</div>

</form>
</div>
</div>

<?php endif; ?>

<div class="card">

<div class="card-header">
<h3 class="card-title">List Tiket Gangguan</h3>
</div>

<div class="card-body table-responsive">

<table class="table table-bordered table-hover">

<thead>
<tr>
<th>ID</th>
<th>Pelanggan</th>
<th>Keluhan</th>
<th>Teknisi</th>
<th>Status</th>
<th>Dibuat</th>
<th>Aksi</th>
</tr>
</thead>

<tbody>

<?php

$sql = "
    SELECT t.*, p.nama pelanggan, u.nama teknisi
    FROM tiket t
    JOIN pelanggan p ON p.id = t.pelanggan_id
    LEFT JOIN users u ON u.id = t.teknisi_id
";

if ($role === 'teknisi') {
    $sql .= " WHERE t.status='baru' OR t.teknisi_id=" . (int)$user['id'];
}

$sql .= " ORDER BY t.id DESC";

$rows = $pdo->query($sql)->fetchAll();

foreach ($rows as $r):
?>

<tr>

<td>#<?= $r['id'] ?></td>
<td><?= e($r['pelanggan']) ?></td>
<td><?= e($r['keluhan']) ?></td>
<td><?= e($r['teknisi'] ?? '-') ?></td>
<td><?= badge_status($r['status']) ?></td>
<td><?= e($r['created_at']) ?></td>

<td>

<?php if (
    $role === 'teknisi' &&
    $r['status'] === 'baru' &&
    !$r['teknisi_id']
): ?>

<form method="post">

<input type="hidden" name="action" value="take_ticket">
<input type="hidden" name="id" value="<?= $r['id'] ?>">

<button class="btn btn-sm btn-primary">Ambil tiket</button>

</form>

<?php elseif (
    $role === 'teknisi' &&
    $r['status'] === 'diproses' &&
    (int)$r['teknisi_id'] === (int)$user['id']
): ?>

<form method="post" class="d-flex gap-1">

<input type="hidden" name="action" value="finish_ticket">
<input type="hidden" name="id" value="<?= $r['id'] ?>">

<input class="form-control form-control-sm"
name="catatan_teknisi"
placeholder="Catatan pekerjaan"
required>

<button class="btn btn-sm btn-success">Selesai</button>

</form>

<?php else: ?>

<span class="text-secondary small">
<?= e($r['catatan_teknisi'] ?? '') ?>
</span>

<?php endif; ?>

</td>
</tr>

<?php endforeach; ?>

<?php if (!$rows): ?>

<tr>
<td colspan="7" class="text-center text-secondary">
Belum ada tiket.
</td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>
</div>




<!-- LAPORAN DAN RIWAYAT -->
<?php elseif ($page === 'laporan'):

$sql = "
    SELECT
        t.id,
        t.keluhan,
        t.status,
        t.created_at,
        t.updated_at,
        t.catatan_teknisi,
        p.nama pelanggan,
        u.nama teknisi
    FROM tiket t
    JOIN pelanggan p ON p.id = t.pelanggan_id
    LEFT JOIN users u ON u.id = t.teknisi_id
    ORDER BY t.id DESC
";

$rows = $pdo->query($sql)->fetchAll();

?>

<div class="card">

<div class="card-header">

<h3 class="card-title">Riwayat Tiket</h3>

<div class="card-tools">

<button class="btn btn-sm btn-outline-primary"
onclick="window.print()">

<i class="bi bi-printer"></i> Cetak

</button>

</div>
</div>

<div class="card-body table-responsive">

<table class="table table-bordered">

<thead>
<tr>
<th>ID</th>
<th>Pelanggan</th>
<th>Keluhan</th>
<th>Teknisi</th>
<th>Status</th>
<th>Catatan</th>
<th>Dibuat</th>
<th>Update</th>
</tr>
</thead>

<tbody>

<?php foreach ($rows as $r): ?>

<tr>

<td>#<?= $r['id'] ?></td>
<td><?= e($r['pelanggan']) ?></td>
<td><?= e($r['keluhan']) ?></td>
<td><?= e($r['teknisi'] ?? '-') ?></td>
<td><?= badge_status($r['status']) ?></td>
<td><?= e($r['catatan_teknisi']) ?></td>
<td><?= e($r['created_at']) ?></td>
<td><?= e($r['updated_at']) ?></td>

</tr>

<?php endforeach; ?>

</tbody>
</table>
</div>
</div>

<?php endif; ?>

</div>
</div>
</main>


<!-- FOOTER -->
<footer class="app-footer">
<strong>WiFi Management</strong> ~ Project Pemrograman web dengan AdminLTE by Koneksivitas Tanpa Batas ~
</footer>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/adminlte.min.js"></script>

</body>
</html>