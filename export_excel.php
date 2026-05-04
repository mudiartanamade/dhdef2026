<?php
require 'db.php';

// --- BAGIAN 1: SETTING ZONA WAKTU (WITA) ---
// 1. Paksa PHP menggunakan waktu Denpasar
date_default_timezone_set('Asia/Makassar'); 

// 2. Paksa MySQL menggunakan waktu Denpasar (+08:00)
// Ini akan mengonversi 'waktu_input' dari server time ke WITA secara otomatis
$pdo->exec("SET time_zone = '+08:00';");

// --- BAGIAN 2: LOGIKA EXCEL ---
$filename = "Data_Absensi_DEF2026_" . date('Ymd_His') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Deteksi Domain untuk URL Gambar
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domain = $protocol . $_SERVER['HTTP_HOST']; 
$path = dirname($_SERVER['PHP_SELF']); 
$baseUrl = $domain . $path . '/uploads/'; 

// KODE BARU (LOGIKA FILTER)
$whereClause = [];
$params = [];

// 1. Tangkap Filter dari URL
$f_tanggal   = isset($_GET['f_tanggal']) ? $_GET['f_tanggal'] : '';
$f_aktifitas = isset($_GET['f_aktifitas']) ? $_GET['f_aktifitas'] : '';
$f_status    = isset($_GET['f_status']) ? $_GET['f_status'] : '';

// 2. Susun Kondisi Jika Ada Filter
if (!empty($f_tanggal)) {
    $whereClause[] = "tanggal = ?";
    $params[] = $f_tanggal;
}
if (!empty($f_aktifitas)) {
    $whereClause[] = "jenis_aktifitas = ?";
    $params[] = $f_aktifitas;
}
if (!empty($f_status)) {
    $whereClause[] = "status = ?";
    $params[] = $f_status;
}

// 3. Gabungkan Query
$sql = "SELECT * FROM attendance";
if (count($whereClause) > 0) {
    $sql .= " WHERE " . implode(" AND ", $whereClause);
}
$sql .= " ORDER BY id DESC";

// 4. Eksekusi Query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th { background-color: #0d6efd; color: white; border: 1px solid #000; padding: 10px; vertical-align: middle; }
        td { border: 1px solid #000; padding: 5px; vertical-align: middle; text-align: center; }
        .text-left { text-align: left; }
    </style>
</head>
<body>

    <center>
        <h2>LAPORAN KEHADIRAN DENPASAR EDUCATION FESTIVAL 2026</h2>
        <p>Diunduh pada: <?= date('d-m-Y H:i:s') ?> WITA</p>
    </center>
    <br>

    <table border="1">
        <thead>
            <tr>
                <th width="50">No</th>
                <th width="180">Waktu Input (WITA)</th> <th width="200">Nama Lengkap</th>
                <th width="120">Jenis Kelamin</th>
                <th width="200">Instansi</th>
                <th width="120">No WhatsApp</th>
                <th width="150">Jenis Aktifitas</th>
                <th width="100">Status</th>
                <th width="150">Titik Koordinat</th>
                <th width="120">Foto Selfie</th>
                <th width="120">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1; 
            foreach($data as $row): 
                $linkFoto = $baseUrl . $row['foto_selfie'];
                $linkTTD  = $baseUrl . $row['tanda_tangan'];
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $row['waktu_input'] ?></td>
                <td class="text-left"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                <td><?= htmlspecialchars($row['jenis_kelamin']) ?></td>
                <td class="text-left"><?= htmlspecialchars($row['instansi']) ?></td>
                <td>'<?= htmlspecialchars($row['no_wa']) ?></td>
                <td><?= $row['jenis_aktifitas'] ?></td>
                <td><?= $row['status'] ?></td>
                
                <td>
                    <small><?= $row['latitude_user'] ?>, <?= $row['longitude_user'] ?></small>
                </td>
                
                <td height="65">
                    <?php if(!empty($row['foto_selfie'])): ?>
                        <img src="<?= $linkFoto ?>" height="60" width="60" style="object-fit: cover; border-radius: 4px;">
                    <?php else: ?> - <?php endif; ?>
                </td>
                
                <td height="65">
                    <?php if(!empty($row['tanda_tangan'])): ?>
                        <img src="<?= $linkTTD ?>" height="60" style="max-width: 100px;">
                    <?php else: ?> - <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>