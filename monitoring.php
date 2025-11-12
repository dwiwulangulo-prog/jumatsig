<?php
session_start();
require 'config.php';

// Cek login dan role
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header('Location: login.php');
    exit();
}

// =======================
// PEMETAAN AREA DAN TRO
// =======================
function getArea($tro) {
    $tro = strtolower(trim($tro));
    $area_map = [
        "Area Aceh" => ["tro banda aceh", "tro langsa", "tro lhokseumawe", "tro meulaboh"],
        "Area Jambi" => ["tro jambi", "tro muara bungo"],
        "Area Ridar" => ["tro dumai", "gm pekan baru", "tro indragiri hulu", "tro pekanbaru"],
        "Area Rikep" => ["teritory representatife office mso", "tro batam inner", "tro tanjung balai karimun", "tro tanjung pinang"],
        "Area Sumbar" => ["tro bukit tinggi 1", "tro bukit tinggi 2", "tro padang outer", "tro solok", "tro padang inner"],
        "Area Sumsel dan Babel" => ["tro batu raja", "tro belitung", "tro lubuk linggau", "tro palembang 1", "tro palembang 2", "tro palembang 3", "tm bangka"],
        "Area Sumut" => ["gmp medan", "tm siantar", "tro binjai", "tro deli serdang", "tro kabanjahe", "tro kisaran", "tro medan", "tro padang sidempuan", "tro rantau prapat", "tro sibolga"],
        "Area Lampung dan Bengkulu" => ["tro bandar lampung", "tro metro dan kota bumi", "tro muko muko", "tm bengkulu"]
    ];

    foreach ($area_map as $area => $list) {
        if (in_array($tro, $list)) return $area;
    }
    return "Area Lain";
}

// =======================
// HAPUS DATA
// =======================
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    mysqli_query($conn, "DELETE FROM uploads WHERE id = $id");
    header("Location: monitoring.php");
    exit;
}

// =======================
// FILTER INPUT
// =======================
$tgl_dari = $_GET['tgl_dari'] ?? '';
$tgl_sampai = $_GET['tgl_sampai'] ?? '';
$filter_area = $_GET['area'] ?? '';

$query = "SELECT u.*, g.nama_gedung FROM uploads u 
          LEFT JOIN gedung g ON u.gedung_id = g.id
          ORDER BY u.tro_username ASC, u.waktu_upload DESC";
$res = mysqli_query($conn, $query);
$uploads = [];

while ($r = mysqli_fetch_assoc($res)) {
    $r['area'] = getArea($r['tro_username']);

    foreach (['foto_before', 'foto_progress', 'foto_after'] as $f) {
        if (!empty($r[$f]) && !str_starts_with($r[$f], 'uploads/')) {
            $r[$f] = 'uploads/' . basename($r[$f]);
        }
    }
    $uploads[] = $r;
}

// =======================
// FILTERING DATA
// =======================
$uploads = array_filter($uploads, function($r) use ($tgl_dari, $tgl_sampai, $filter_area) {

    if ($filter_area && $r['area'] !== $filter_area) return false;

    $time = strtotime($r['waktu_upload']);

    if ($tgl_dari && date('Y-m-d', $time) < $tgl_dari) return false;
    if ($tgl_sampai && date('Y-m-d', $time) > $tgl_sampai) return false;

    return true;
});

// URUTKAN AREA & TRO
usort($uploads, fn($a, $b) => [$a['area'], $a['tro_username']] <=> [$b['area'], $b['tro_username']]);

// BATAS WAKTU TEPAT WAKTU
$deadline = "12:00:00";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Birawa Infrastruktur Regional</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
body {
    background: #f7f7f7;
}
.container {
    margin-top: 30px;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
table img {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 6px;
}
.table-dark th {
    text-transform: uppercase;
    text-align: center;
}
.header-pdf {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.header-pdf img {
    height: 70px;
}
.table-container {
    page-break-inside: avoid;
}
</style>
</head>

<body>
<div class="container" id="pdf-area">
    <div class="header-pdf">
        <img src="lojupri.jpg.jpg" alt="Logo BIR">
        <div class="text-center flex-grow-1">
            <h3 class="fw-bold mb-0">Laporan Birawa Infrastruktur Regional</h3>
            <p class="mb-0">Telkom Property Regional 1 - Sumatera</p>
        </div>
        <img src="lo.jpg.png" alt="Logo Telkom">
    </div>

    <!-- FILTER -->
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-3">
            <label>Dari:</label>
            <input type="date" name="tgl_dari" class="form-control" value="<?= htmlspecialchars($tgl_dari) ?>">
        </div>

        <div class="col-md-3">
            <label>Sampai:</label>
            <input type="date" name="tgl_sampai" class="form-control" value="<?= htmlspecialchars($tgl_sampai) ?>">
        </div>

        <div class="col-md-4">
            <label>Area:</label>
            <select name="area" class="form-select">
                <option value="">-- Semua Area --</option>
                <?php 
                $area_list = ["Area Aceh","Area Jambi","Area Ridar","Area Rikep","Area Sumbar","Area Sumsel dan Babel","Area Sumut","Area Lampung dan Bengkulu","Area Lain"];
                foreach ($area_list as $a):
                    $sel = ($filter_area === $a) ? 'selected' : '';
                    echo "<option value='$a' $sel>$a</option>";
                endforeach;
                ?>
            </select>
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Cari</button>
        </div>
    </form>

    <div class="d-flex justify-content-between mb-3">
        <a href="dashboard_admin.php" class="btn btn-secondary">⬅️ Kembali</a>
        <button id="exportPDF" class="btn btn-danger">📄 Export PDF</button>
    </div>

    <!-- TABEL -->
    <div id="pdf-content">
    <?php 
    if (empty($uploads)) {
        echo "<p class='text-center mt-4'>Tidak ada data ditemukan.</p>";
    } else {
        $no = 1;
        $current_area = "";
        $current_tro = "";

        foreach ($uploads as $r) {
            if ($current_area != $r['area']) {
                if ($current_tro != "") echo "</tbody></table>";
                $current_area = $r['area'];
                echo "<h4 class='bg-primary text-white text-center py-2 mt-4'>{$current_area}</h4>";
                $current_tro = "";
            }

            if ($current_tro != $r['tro_username']) {
                if ($current_tro != "") echo "</tbody></table>";
                $current_tro = $r['tro_username'];
                echo "<h6 class='bg-dark text-white text-center py-2'>{$current_tro}</h6>
                      <table class='table table-bordered text-center align-middle table-container'>
                      <thead class='table-dark'>
                        <tr>
                            <th>No</th>
                            <th>Nama Gedung</th>
                            <th>Waktu Upload</th>
                            <th>Foto Sebelum</th>
                            <th>Foto Progress</th>
                            <th>Foto Sesudah</th>
                            <th class='no-print'>Hapus</th>
                        </tr>
                      </thead><tbody>";
                $no = 1;
            }

            $jam_upload = date('H:i:s', strtotime($r['waktu_upload']));
            $warna = ($jam_upload <= $deadline) ? 'green' : 'red';

            $jam = date('H:i', strtotime($r['waktu_upload']));
            $tgl = date('Y-m-d', strtotime($r['waktu_upload']));

            echo "<tr>
                <td>{$no}</td>
                <td>{$r['nama_gedung']}</td>

                <!-- Waktu Upload dengan Warna -->
                <td><strong style='color: {$warna};'>{$tgl} {$jam}</strong></td>

                <td><img src='{$r['foto_before']}' alt='before'></td>
                <td><img src='{$r['foto_progress']}' alt='progress'></td>
                <td><img src='{$r['foto_after']}' alt='after'></td>

                <td class='no-print'>
                    <a href='?hapus={$r['id']}' onclick='return confirm(\"Yakin hapus data ini?\")' class='btn btn-sm btn-danger'>Hapus</a>
                </td>
            </tr>";
            $no++;
        }
        echo "</tbody></table>";
    }
    ?>

    <!-- ===================== -->
    <!-- KETERANGAN (HIJAU / MERAH) -->
    <!-- ===================== -->
    <div class="mt-4">
        <h6><strong>Keterangan:</strong></h6>
        <p>
            <span style="color:green; font-weight:bold;">● Tepat Waktu</span> = Upload dilakukan sebelum ≤ 12:00 WIB<br>
            <span style="color:red; font-weight:bold;">● Terlambat</span> = Upload dilakukan setelah > 12:00 WIB
        </p>
    </div>

    </div>
</div>

<!-- SCRIPT EXPORT PDF -->
<script>
document.getElementById("exportPDF").addEventListener("click", () => {
    const buttons = document.querySelectorAll('.btn, .no-print');
    buttons.forEach(b => b.style.display = 'none');

    const pdfArea = document.createElement("div");
    const header = document.querySelector(".header-pdf").cloneNode(true);
    const content = document.getElementById("pdf-content").cloneNode(true);

    content.querySelectorAll("table").forEach(tbl => {
        tbl.classList.add("table-container");
    });

    pdfArea.appendChild(header);
    pdfArea.appendChild(content);
    document.body.appendChild(pdfArea);

    const opt = {
        margin: 5,
        filename: 'Laporan_Birawa_Infrastruktur_Regional.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, scrollY: 0 },
        jsPDF: { unit: 'mm', format: 'a3', orientation: 'portrait' }
    };

    html2pdf().set(opt).from(pdfArea).save().then(() => {
        pdfArea.remove();
        buttons.forEach(b => b.style.display = 'inline-block');
    });
});
</script>

<footer class="text-center py-4">
    <small class="text-muted">
        &copy; 2025 Telkom Property Regional 1. All rights reserved.
    </small>
</footer>

</body>
</html>