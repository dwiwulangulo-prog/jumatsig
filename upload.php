<?php
session_start();
require 'config.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'TRO') { 
    header('Location: login.php'); 
    exit(); 
}

$username = $_SESSION['username'];
date_default_timezone_set('Asia/Jakarta');


// ===============================================
// PROSES UPLOAD FOTO
// ===============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $gedung_id = intval($_POST['gedung_id']);

    // Cek apakah sudah upload hari ini untuk gedung ini
    $cek = mysqli_query($conn, "
        SELECT id FROM uploads 
        WHERE tro_username='" . mysqli_real_escape_string($conn, $username) . "'
        AND gedung_id=$gedung_id
        AND DATE(waktu_upload)=CURDATE()
        LIMIT 1
    ");

    if ($cek && mysqli_num_rows($cek) > 0) {
        die('<div style="text-align:center;margin-top:50px;font-family:sans-serif;color:red;">
        <h3>📸 Kamu sudah mengupload untuk gedung ini hari ini.</h3>
        <a href="dashboard_tro.php">⬅️ Kembali ke Dashboard</a></div>');
    }


    // ---------------------------------------
    // Folder upload
    // ---------------------------------------
    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);


    // ---------------------------------------
    // Fungsi simpan file + CEK DUPLIKAT FOTO
    // ---------------------------------------
    function saveFileLocal($file, $prefix, $conn, $gedung_id) {
        global $uploadDir;

        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png'];
        if (!in_array($ext, $allowed)) return null;

        // Ukuran maksimum
        if ($file['size'] > 5 * 1024 * 1024) return null;

        // Hitung HASH file
        $hash = hash_file("sha256", $file['tmp_name']);

        // ❗ CEK HASH DI DATABASE (foto tidak boleh dipakai gedung lain)
        $stmt = mysqli_prepare($conn, "
            SELECT id FROM uploads
            WHERE (hash_before=? OR hash_progress=? OR hash_after=?)
            AND gedung_id != ?
            LIMIT 1
        ");
        mysqli_stmt_bind_param($stmt, "sssi", $hash, $hash, $hash, $gedung_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($res && mysqli_num_rows($res) > 0) {
            die('<div style="text-align:center;margin-top:50px;font-family:sans-serif;color:red;">
            <h3>❌ Gagal Upload!</h3>
            <p>Foto ini sudah pernah digunakan untuk gedung lain.</p>
            <p>Gunakan foto yang berbeda.</p>
            <a href="dashboard_tro.php" class="btn btn-danger mt-3">⬅ Kembali</a>
            </div>');
        }

        // Nama file baru
        $fname = $prefix . '' . time() . '' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $uploadDir . '/' . $fname;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            return [
                "path" => 'uploads/' . $fname,
                "hash" => $hash
            ];
        }

        return null;
    }


    // -------------------------
    // Simpan file
    // -------------------------
    $before   = saveFileLocal($_FILES['foto_before'],   'before',   $conn, $gedung_id);
    $progress = saveFileLocal($_FILES['foto_progress'], 'progress', $conn, $gedung_id);
    $after    = saveFileLocal($_FILES['foto_after'],    'after',    $conn, $gedung_id);

    if (!$before || !$progress || !$after) {
        die('<div style="text-align:center;margin-top:50px;font-family:sans-serif;color:red;">
        <h3>⚠️ Gagal upload file.</h3>
        <p>Pastikan ukuran ≤ 5MB dan format JPG/JPEG/PNG.</p>
        <a href="dashboard_tro.php">⬅️ Kembali ke Dashboard</a></div>');
    }


    // ---------------------------------------
    //  INSERT DATABASE
    // ---------------------------------------
    $stmt = mysqli_prepare($conn, "
        INSERT INTO uploads 
        (tro_username, gedung_id, 
         foto_before, foto_progress, foto_after,
         hash_before, hash_progress, hash_after)
        VALUES (?,?,?,?,?,?,?,?)
    ");

    mysqli_stmt_bind_param(
        $stmt, "sissssss",
        $username, $gedung_id,
        $before['path'], $progress['path'], $after['path'],
        $before['hash'], $progress['hash'], $after['hash']
    );

    mysqli_stmt_execute($stmt);

    // Sukses
    header('Location: dashboard_tro.php');
    exit();
}



// ===============================================
// FORM UPLOAD (TIDAK DIUBAH)
// ===============================================

$gedung_id = intval($_GET['gedung_id'] ?? 0);

$gedung = mysqli_query($conn, "SELECT nama_gedung FROM gedung WHERE id=$gedung_id LIMIT 1");
$gedung_nama = ($gedung && mysqli_num_rows($gedung) > 0)
    ? mysqli_fetch_assoc($gedung)['nama_gedung']
    : 'Gedung Tidak Dikenal';

$cek = mysqli_query($conn, "
    SELECT id FROM uploads 
    WHERE tro_username='".mysqli_real_escape_string($conn,$username)."'
    AND gedung_id=$gedung_id
    AND DATE(waktu_upload)=CURDATE()
    LIMIT 1");

$already = ($cek && mysqli_num_rows($cek) > 0);

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Upload Foto - Jumat Bersih</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #ff5e00, #ff9500);
  min-height: 100vh;
  color: #fff;
  text-align: center;
  padding: 20px;
}
.card {
  background: #fff;
  color: #333;
  border-radius: 16px;
  padding: 25px;
  width: 520px;
  margin: 40px auto;
  box-shadow: 0 8px 18px rgba(0,0,0,0.2);
}
.btn-upload {
  background: linear-gradient(90deg, #ff0000, #ff8c00, #ffd000);
  border: none;
  color: white;
  font-weight: 600;
}
</style>
</head>
<body>

<h2 class="fw-bold mt-3">UPLOAD FOTO JUMSIH</h2>
<p><strong><?= htmlspecialchars($gedung_nama) ?></strong> (ID: <?= $gedung_id ?>)</p>

<?php if ($already): ?>
  <div class="alert alert-info">📸 Kamu sudah upload untuk gedung ini hari ini.</div>
  <a href="dashboard_tro.php" class="btn btn-outline-light mt-3">⬅️ Kembali</a>

<?php else: ?>
<div class="card">
  <h5 class="fw-bold text-center mb-3">Form Upload Foto</h5>

  <form action="upload.php" method="post" enctype="multipart/form-data">
    <input type="hidden" name="gedung_id" value="<?= $gedung_id ?>">

    <div class="mb-3 text-start">
      <label class="form-label">Foto Before</label>
      <input type="file" name="foto_before" class="form-control" accept=".jpg,.jpeg,.png" required>
    </div>

    <div class="mb-3 text-start">
      <label class="form-label">Foto Progress</label>
      <input type="file" name="foto_progress" class="form-control" accept=".jpg,.jpeg,.png" required>
    </div>

    <div class="mb-3 text-start">
      <label class="form-label">Foto After</label>
      <input type="file" name="foto_after" class="form-control" accept=".jpg,.jpeg,.png" required>
    </div>

    <button class="btn btn-upload w-100 py-2">Upload</button>
  </form>

  <a href="dashboard_tro.php" class="btn btn-outline-dark mt-3 w-100">⬅️ Kembali</a>
</div>
<?php endif; ?>

</body>
</html>