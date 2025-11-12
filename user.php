<?php
// user.php (Admin only - manajemen TRO)
session_start();
require 'config.php';
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') { 
    header('Location: login.php'); 
    exit(); 
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $u = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $p = $_POST['password'];
    $area = trim(mysqli_real_escape_string($conn, $_POST['area']));
    if ($u && $p) {
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username='$u' LIMIT 1");
        if (mysqli_num_rows($cek) > 0) $msg = 'Username sudah ada.';
        else {
            $hash = password_hash($p, PASSWORD_DEFAULT);
            mysqli_query($conn, "INSERT INTO users (username,password,role,area) VALUES ('$u','".mysqli_real_escape_string($conn,$hash)."','TRO','$area')");
            $msg = 'User TRO dibuat.';
        }
    } else $msg = 'Isi username & password.';
}

if (isset($_POST['edit_password'])) {
    $id = intval($_POST['user_id']);
    $newpass = $_POST['new_password'];
    if ($newpass) {
        $hash = password_hash($newpass, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password='".mysqli_real_escape_string($conn,$hash)."' WHERE id=$id");
        $msg = 'Password berhasil diubah.';
    } else {
        $msg = 'Password baru tidak boleh kosong.';
    }
}

if (isset($_GET['del'])) {
    $id = intval($_GET['del']);
    mysqli_query($conn, "DELETE FROM users WHERE id=$id AND role='TRO'");
    $msg = 'User dihapus.';
}

$list = mysqli_query($conn, "SELECT * FROM users ORDER BY role DESC, username ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manajemen User</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background:linear-gradient(-45deg,#ff0000,#ff7300,#ffcc00);min-height:100vh">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="text-white">Manajemen User</h4>
    <div>
      <a href="dashboard_admin.php" class="btn btn-outline-secondary">⬅️ Kembali ke Dashboard</a>
      <a href="logout.php" class="btn btn-secondary">Logout</a>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="alert alert-info"><?=htmlspecialchars($msg)?></div>
  <?php endif; ?>

  <div class="card p-3 mb-3">
    <h5>Tambah TRO</h5>
    <form method="post" class="row g-2">
      <div class="col-md-3"><input name="username" class="form-control" placeholder="username" required></div>
      <div class="col-md-3"><input name="password" class="form-control" placeholder="password" required></div>
      <div class="col-md-4"><input name="area" class="form-control" placeholder="area"></div>
      <div class="col-md-2"><button name="create" class="btn btn-primary w-100">Tambah</button></div>
    </form>
  </div>

  <table class="table table-bordered bg-white">
    <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Area</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while ($r = mysqli_fetch_assoc($list)): ?>
      <tr>
        <td><?= $r['id'] ?></td>
        <td><?= htmlspecialchars($r['username']) ?></td>
        <td><?= $r['role'] ?></td>
        <td><?= htmlspecialchars($r['area']) ?></td>
        <td>
          <?php if ($r['role'] === 'TRO'): ?>
            <!-- Tombol Edit Password -->
            <a href="#" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editPassModal<?= $r['id'] ?>">Edit Password</a>
            <!-- Tombol Hapus -->
            <a href="?del=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus user?')">Hapus</a>

            <!-- Modal Edit Password -->
            <div class="modal fade" id="editPassModal<?= $r['id'] ?>" tabindex="-1">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="post">
                    <div class="modal-header">
                      <h5 class="modal-title">Edit Password - <?= htmlspecialchars($r['username']) ?></h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" name="user_id" value="<?= $r['id'] ?>">
                      <input type="password" name="new_password" class="form-control" placeholder="Password baru" required>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                      <button type="submit" name="edit_password" class="btn btn-primary">Simpan</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          <?php else: ?>
            <span class="text-muted">-</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

