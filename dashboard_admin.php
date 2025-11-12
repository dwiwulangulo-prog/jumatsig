<?php
// dashboard_admin.php
session_start();
require 'config.php';
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header('Location: login.php'); exit();
}

$msg = '';

// Tambah TRO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_tro') {
    $u = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $p = $_POST['password'];
    $area = trim(mysqli_real_escape_string($conn, $_POST['area']));
    if ($u !== '' && $p !== '') {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username='$u' LIMIT 1");
        if (mysqli_num_rows($cek) > 0) $msg = 'Username sudah dipakai.';
        else {
            $hash = password_hash($p, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (username,password,role,area) VALUES (?,?, 'TRO', ?)");
            mysqli_stmt_bind_param($stmt, "sss", $u, $hash, $area);
            mysqli_stmt_execute($stmt);
            $msg = 'TRO berhasil ditambahkan.';
        }
    } else $msg = 'Username dan password wajib diisi.';
}

// Reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_id'])) {
    $id = intval($_POST['reset_id']);
    $default = password_hash('tro123', PASSWORD_DEFAULT);
    mysqli_query($conn, "UPDATE users SET password='".mysqli_real_escape_string($conn,$default)."' WHERE id=$id AND role='TRO'");
    $msg = 'Password TRO direset ke "tro123".';
}

// Edit area
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $id = intval($_POST['edit_id']);
    $area = mysqli_real_escape_string($conn, $_POST['area']);
    mysqli_query($conn, "UPDATE users SET area='$area' WHERE id=$id AND role='TRO'");
    $msg = 'Area diperbarui.';
}

// Hapus TRO
if (isset($_GET['del'])) {
    $id = intval($_GET['del']);
    mysqli_query($conn, "DELETE FROM users WHERE id=$id AND role='TRO'");
    $msg = 'Akun TRO dihapus.';
}

// Ambil list users
$list = mysqli_query($conn, "SELECT * FROM users ORDER BY role DESC, username ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Birawa Infrastruktur Regional 1  - Jumat Bersih</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:linear-gradient(-45deg,#ff0000,#ff7300,#ffcc00);background-size:400% 400%;animation:grad 6s ease infinite;min-height:100vh}
@keyframes grad{0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%}}
.logo{height:90px}
.card-area{margin-top:20px}
</style>
</head>
<body>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-3">
      <img src="lojupri.jpg.jpg" class="logo" alt="logo">
      <div class="text-white">
        <h4 style="margin:0">Dashboard Birawa Infrastruktur Regional 1</h4>
        <small>Selamat datang, <?=htmlspecialchars($_SESSION['username'])?></small>
      </div>
    </div>
    <div>
      <a href="monitoring.php" class="btn btn-warning">📊 Monitoring</a>
      <a href="performa.php" class="btn btn-success">📈 Performa</a>
      <a href="logout.php" class="btn btn-secondary">Logout</a>
    </div>
  </div>

  <?php if($msg): ?><div class="alert alert-info"><?=htmlspecialchars($msg)?></div><?php endif; ?>

  <div class="card p-3 mb-3">
    <h5>Tambah TRO</h5>
    <form method="post" class="row g-2">
      <input type="hidden" name="action" value="add_tro">
      <div class="col-md-3"><input name="username" class="form-control" placeholder="username (unique)" required></div>
      <div class="col-md-3"><input name="password" class="form-control" placeholder="password" required></div>
      <div class="col-md-4"><input name="area" class="form-control" placeholder="area (optional)"></div>
      <div class="col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
    </form>
  </div>

  <div class="card p-3 card-area">
    <h5>Daftar Pengguna</h5>
    <table class="table table-bordered bg-white text-center align-middle">
      <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Area</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php while ($r = mysqli_fetch_assoc($list)): ?>
        <tr>
          <td><?= $r['id'] ?></td>
          <td><?= htmlspecialchars($r['username']) ?></td>
          <td><?= $r['role'] ?></td>
          <td>
            <?php if ($r['role'] == 'TRO'): ?>
            <form method="post" class="d-flex justify-content-center align-items-center">
              <input type="hidden" name="edit_id" value="<?= $r['id'] ?>">
              <input name="area" class="form-control form-control-sm w-75" value="<?= htmlspecialchars($r['area']) ?>">
              <button class="btn btn-sm btn-success ms-1">Save</button>
            </form>
            <?php else: ?>
              <?= htmlspecialchars($r['area']) ?>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($r['role'] == 'TRO'): ?>
              <form method="post" style="display:inline;">
                <input type="hidden" name="reset_id" value="<?= $r['id'] ?>">
                <button class="btn btn-sm btn-warning" onclick="return confirm('Reset password ke tro123?')">Reset PW</button>
              </form>
              <a href="?del=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus akun ini?')">Hapus</a>
            <?php else: ?>
              <span class="text-muted">Admin</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
