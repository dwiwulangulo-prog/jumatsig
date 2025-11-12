<?php
// dashboard_tro.php
session_start();
require 'config.php';
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'TRO') {
    header('Location: login.php'); exit();
}

$username = $_SESSION['username'];
$res = mysqli_query($conn, "SELECT * FROM gedung WHERE tro_username='".mysqli_real_escape_string($conn,$username)."'");
$gedung_list = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard TRO - Jumat Bersih</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:linear-gradient(-45deg,#ff0000,#ff7300,#ffcc00);background-size:400% 400%;animation:grad 6s ease infinite;min-height:100vh}
@keyframes grad{0%{background-position:0% 50%}50%{background-position:100% 50%}100%{background-position:0% 50%}}
.logo{height:90px}
.card{margin-bottom:12px}
.jam-hijau{color:green;font-weight:bold}
.jam-merah{color:red;font-weight:bold}
.jam-abu{color:gray;font-weight:bold}
</style>
</head>

<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-3">
      <img src="lojupri.jpg.jpg" class="logo" alt="logo">
      <div class="text-white">
        <h4 style="margin:0">Dashboard TRO</h4>
        <small><?=htmlspecialchars($username)?></small>
      </div>
    </div>
    <div>
      <a href="logout.php" class="btn btn-secondary">Logout</a>
    </div>
  </div>

  <p class="text-white">Tanggal: <?=date('d M Y')?></p>

  <div class="row">
    <?php foreach ($gedung_list as $g): 
      $q = mysqli_query($conn, "SELECT waktu_upload FROM uploads WHERE gedung_id=".intval($g['id'])." AND tro_username='".mysqli_real_escape_string($conn,$username)."' AND DATE(waktu_upload)=CURDATE() ORDER BY waktu_upload DESC LIMIT 1");
      $u = ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
      $jam = $u ? date('H:i', strtotime($u['waktu_upload'])) : '-';
      $cls = 'jam-abu';
      if ($u) { $cls = ($jam <= '12:00') ? 'jam-hijau' : 'jam-merah'; }
    ?>
    <div class="col-md-4">
      <div class="card p-3 bg-light">
        <h6><?=htmlspecialchars($g['nama_gedung'])?></h6>
        <p>ID: <?= $g['id'] ?></p>
        <?php if ($u): ?>
          <p>Waktu upload: <span class="<?= $cls ?>"><?= $jam ?></span></p>
        <?php else: ?>
          <p>Waktu upload: <span class="jam-abu">-</span></p>
        <?php endif; ?>
        <a href="upload.php?gedung_id=<?= $g['id'] ?>" class="btn btn-danger">Upload Foto</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
</body>
</html>
