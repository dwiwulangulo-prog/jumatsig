<?php
session_start();
require 'config.php';

// 🔒 Cek login dan role
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// ==========================
// 🔧 Ambil filter (GET / SESSION)
// ==========================
$area = isset($_GET['area']) ? $_GET['area'] : ($_SESSION['selected_area'] ?? '');
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : ($_SESSION['selected_tahun'] ?? date('Y'));
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : ($_SESSION['selected_bulan'] ?? date('m'));
$tanggal = isset($_GET['tanggal']) ? intval($_GET['tanggal']) : ($_SESSION['selected_tanggal'] ?? '');

// Simpan filter
$_SESSION['selected_area'] = $area;
$_SESSION['selected_tahun'] = $tahun;
$_SESSION['selected_bulan'] = $bulan;
$_SESSION['selected_tanggal'] = $tanggal;

// ==========================
// 🔍 Query Data Performa
// ==========================
$query = "
    SELECT 
        us.area, 
        g.tro_username, 
        COUNT(DISTINCT g.id) AS total_gedung,
        COUNT(DISTINCT CASE 
            WHEN u.waktu_upload IS NOT NULL 
            AND TIME(u.waktu_upload) <= '11:00:00' 
            THEN g.id END
        ) AS tepat_waktu
    FROM gedung g
    LEFT JOIN uploads u 
        ON g.id = u.gedung_id
        AND YEAR(u.waktu_upload) = $tahun
        AND MONTH(u.waktu_upload) = $bulan
";

if (!empty($tanggal)) {
    $query .= " AND DAY(u.waktu_upload) = $tanggal ";
}

$query .= "
    LEFT JOIN users us ON g.tro_username = us.username
    WHERE 1=1
";

if (!empty($area)) {
    $cleanArea = trim(str_ireplace('AREA ', '', $area));
    $query .= " AND us.area LIKE '%" . mysqli_real_escape_string($conn, $cleanArea) . "%'";
}

$query .= " GROUP BY us.area, g.tro_username ORDER BY us.area ASC";

$result = mysqli_query($conn, $query);

// ==========================
// 🧮 Olah Data
// ==========================
$area_performa = [];
$tro_performa = [];

if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $areaNama = $row['area'] ?? 'Tidak Diketahui';
        $tro = $row['tro_username'];
        $total = intval($row['total_gedung']);
        $tepat = intval($row['tepat_waktu']);
        $persen = ($total > 0) ? round(($tepat / $total) * 100, 2) : 0;

        // Data per TRO
        $tro_performa[] = [
            'area' => $areaNama,
            'tro' => $tro,
            'total' => $total,
            'tepat' => $tepat,
            'terlambat' => $total - $tepat,
            'persen' => $persen
        ];

        // Hitung rata-rata per area
        if (!isset($area_performa[$areaNama])) {
            $area_performa[$areaNama] = ['total' => 0, 'count' => 0];
        }
        $area_performa[$areaNama]['total'] += $persen;
        $area_performa[$areaNama]['count']++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Performa TRO - Jumat Bersih</title>
<link rel="icon" href="assets/images/logoTelkomFavicon.png" type="image/png">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- ✅ Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #f4f6f8;
    margin: 0;
    padding: 0;
}
h2 {
    text-align: center;
    color: #222;
    margin-top: 30px;
}
.container {
    padding: 20px;
    max-width: 1300px;
    margin: auto;
}
form {
    background: white;
    padding: 15px 20px;
    border-radius: 8px;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 15px;
    margin-bottom: 25px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
label {
    font-weight: 600;
}
select {
    padding: 8px 12px;
    border-radius: 6px;
    border: 1px solid #ddd;
    background: #fafafa;
}
.card {
    background: white;
    border-radius: 10px;
    padding: 15px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    text-align: center;
}
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}
.card h3 {
    margin-bottom: 8px;
    color: #333;
}
.card p {
    margin: 3px 0;
    color: #666;
}
.btn {
    background-color: #d70000;
    color: white;
    padding: 8px 15px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
}
.btn:hover {
    background-color: #a50000;
}
</style>
</head>
<body>

<div class="container">
    <h2>📊 Performa TRO - Jumat Bersih</h2>
    <div class="text-center mb-3">
        <a href="dashboard_admin.php" class="btn">⬅️ Kembali ke Dashboard</a>
        <a href="logout.php" class="btn" style="background:#555;">Logout</a>
    </div>

    <!-- 🔍 Filter -->
    <form method="GET" action="performa.php">
        <div>
            <label>Area:</label><br>
            <select name="area" onchange="this.form.submit()">
                <option value="">Semua Area</option>
                <?php
                $areas = [
                    'Aceh','Sumut','Sumbar','Ridar','Rikep','Jambi',
                    'Sumsel dan Babel','Lampung dan Bengkulu'
                ];
                foreach ($areas as $a) {
                    $selected = ($area == $a) ? 'selected' : '';
                    echo "<option value='$a' $selected>$a</option>";
                }
                ?>
            </select>
        </div>
        <div>
            <label>Tahun:</label><br>
            <select name="tahun" onchange="this.form.submit()">
                <?php for ($y = date('Y') - 3; $y <= date('Y'); $y++): ?>
                    <option value="<?= $y ?>" <?= ($tahun == $y ? 'selected' : '') ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label>Bulan:</label><br>
            <select name="bulan" onchange="this.form.submit()">
                <?php 
                $bulanIndo = [1=>"Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"];
                for ($b=1;$b<=12;$b++): ?>
                    <option value="<?= $b ?>" <?= ($bulan == $b ? 'selected' : '') ?>><?= $bulanIndo[$b] ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label>Tanggal:</label><br>
            <select name="tanggal" onchange="this.form.submit()">
                <option value="">Semua</option>
                <?php for ($d=1;$d<=31;$d++): ?>
                    <option value="<?= $d ?>" <?= ($tanggal == $d ? 'selected' : '') ?>><?= $d ?></option>
                <?php endfor; ?>
            </select>
        </div>
    </form>

    <!-- 📈 Performa Area -->
    <h3>Rata-rata Performa Area</h3>
    <div class="grid">
        <?php if (!empty($area_performa)): ?>
            <?php foreach ($area_performa as $areaNama => $data): 
                $avg = round($data['total'] / $data['count'], 2);
            ?>
            <div class="card">
                <h3><?= htmlspecialchars($areaNama) ?></h3>
                <p><strong><?= $avg ?>%</strong></p>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Tidak ada data ditemukan.</p>
        <?php endif; ?>
    </div>

    <!-- ✅📊 Grafik Batang Per TRO -->
    <h3 style="margin-top:40px;">Grafik Performa TRO (%)</h3>
    <canvas id="grafikTRO" style="max-height:380px;margin-bottom:40px;"></canvas>

    <!-- 📊 Performa per TRO -->
    <h3>Detail Performa per TRO</h3>
    <div class="grid">
        <?php if (!empty($tro_performa)): ?>
            <?php foreach ($tro_performa as $t): ?>
            <div class="card">
                <h4><?= htmlspecialchars($t['tro']) ?></h4>
                <p>Area: <?= htmlspecialchars($t['area']) ?></p>
                <p>Total Gedung: <?= $t['total'] ?></p>
                <p>Tepat Waktu: <?= $t['tepat'] ?></p>
                <p>Terlambat: <?= $t['terlambat'] ?></p>
                <p><strong style="color:<?= ($t['persen']>=80?'green':($t['persen']>=50?'orange':'red')) ?>;">
                    <?= $t['persen'] ?>%
                </strong></p>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Tidak ada data TRO ditemukan.</p>
        <?php endif; ?>
    </div>

</div>

<!-- ✅ SCRIPT GRAFIK -->
<script>
// Data dari PHP
const troLabels = <?= json_encode(array_column($tro_performa, 'tro')) ?>;
const troPersen = <?= json_encode(array_column($tro_performa, 'persen')) ?>;

// Grafik Batang
const ctx = document.getElementById('grafikTRO').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: troLabels,
        datasets: [{
            label: 'Performa (%)',
            data: troPersen,
            backgroundColor: 'rgba(255, 99, 132, 0.7)',
            borderColor: 'rgba(255, 99, 132, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                max: 100,
                title: { display: true, text: 'Persentase (%)' }
            },
            x: {
                title: { display: true, text: 'TRO' }
            }
        }
    }
});
</script>

</body>
</html>