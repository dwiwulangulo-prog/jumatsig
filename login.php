<?php
// login.php
session_start();
require 'config.php';

if (isset($_SESSION['username'])) {
    header('Location: ' . ($_SESSION['role'] === 'Admin' ? 'dashboard_admin.php' : 'dashboard_tro.php'));
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        $u = mysqli_fetch_assoc($q);
        if (password_verify($password, $u['password'])) {
            $_SESSION['username'] = $u['username'];
            $_SESSION['role'] = $u['role'];
            header('Location: ' . ($u['role'] === 'Admin' ? 'dashboard_admin.php' : 'dashboard_tro.php'));
            exit();
        } else {
            $error = 'Password salah.';
        }
    } else $error = 'Username tidak ditemukan.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login - Jumat Bersih</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:linear-gradient(-45deg,#ff0000,#ff7300,#ffcc00);background-size:400% 400%;animation:grad 6s ease infinite;min-height:100vh;display:flex;align-items:center;justify-content:center}
@keyframes grad{0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%}}
.card{width:360px;padding:24px;border-radius:12px}
.logo{display:block;margin:0 auto 12px;width:140px}
</style>
</head>
<body>
<div class="card bg-light text-center">
    <img src="lo.jpg.png" class="Login-logo" alt="logo telkom">
    <h4>Login Jumat Bersih</h4>
    <?php if ($error): ?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif; ?>
    <form method="post">
        <div class="mb-2"><input name="username" class="form-control" placeholder="Username" required></div>
        <div class="mb-3"><input name="password" type="password" class="form-control" placeholder="Password" required></div>
        <button class="btn btn-danger w-100">Login</button>
    </form>
</div>
</body>
</html>
