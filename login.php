<?php
require_once 'config.php';
require_once 'includes/functions.php';
if (!empty($_SESSION['user'])) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT id, nama, username, password, role, status FROM users WHERE username=? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && $user['status'] === 'aktif' && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        redirect('index.php');
    }
    $error = 'Username atau password salah, atau akun tidak aktif.';
}
?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | WiFi Management</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/adminlte.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head><body class="login-page bg-body-secondary">
<div class="login-box">
<div class="card card-outline card-primary shadow">
<div class="card-header text-center"><h2 class="mb-0"><b>WiFi</b> Management</h2><small class="text-secondary">Sistem Informasi Manajemen Jaringan</small></div>
<div class="card-body">
<p class="login-box-msg">Login untuk memulai</p>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post">
<div class="input-group mb-3"><input class="form-control" name="username" placeholder="Username" required autofocus><span class="input-group-text"><i class="bi bi-person"></i></span></div>
<div class="input-group mb-3"><input class="form-control" type="password" name="password" placeholder="Password" required><span class="input-group-text"><i class="bi bi-lock"></i></span></div>
<button class="btn btn-primary w-100" type="submit">Login</button>
</form>
<div class="text-center mt-3 small text-secondary"> By Koneksivitas Tanpa Batas </div>
</div></div></div>
</body></html>
