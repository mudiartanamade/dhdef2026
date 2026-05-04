<?php
session_start();

// Cek Login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require 'db.php';

// --- HANDLE DELETE DATA (BARU) ---
if (isset($_GET['hapus_id'])) {
    $id = $_GET['hapus_id'];

    // 1. Ambil nama file foto & ttd dulu sebelum data dihapus
    $stmt = $pdo->prepare("SELECT foto_selfie, tanda_tangan FROM attendance WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row) {
        // 2. Hapus file fisik di folder uploads (agar server tidak penuh)
        $fileFoto = "uploads/" . $row['foto_selfie'];
        $fileTTD  = "uploads/" . $row['tanda_tangan'];
        
        if (file_exists($fileFoto)) unlink($fileFoto);
        if (file_exists($fileTTD)) unlink($fileTTD);

        // 3. Hapus data dari database
        $del = $pdo->prepare("DELETE FROM attendance WHERE id = ?");
        $del->execute([$id]);

        // Redirect agar URL bersih (menghapus ?hapus_id=..)
        // Kita gunakan script JS untuk redirect sekaligus alert
        echo "<script>alert('Data berhasil dihapus!'); window.location.href='admin.php';</script>";
        exit;
    }
}

// --- HANDLE UPDATE SETTING ---
if(isset($_POST['update_setting'])) {
    $sql = "UPDATE settings SET latitude_pusat=?, longitude_pusat=?, radius_meter=?, jam_buka=?, jam_tutup=? WHERE id=1";
    $pdo->prepare($sql)->execute([$_POST['lat'], $_POST['long'], $_POST['radius'], $_POST['buka'], $_POST['tutup']]);
    $msg = "Pengaturan disimpan!";
}

// --- LOGIC FILTER DATA ---
$whereClause = [];
$params = [];

$f_tanggal   = isset($_GET['f_tanggal']) ? $_GET['f_tanggal'] : '';
$f_aktifitas = isset($_GET['f_aktifitas']) ? $_GET['f_aktifitas'] : '';
$f_status    = isset($_GET['f_status']) ? $_GET['f_status'] : '';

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

$sqlData = "SELECT * FROM attendance";
if (count($whereClause) > 0) {
    $sqlData .= " WHERE " . implode(" AND ", $whereClause);
}
$sqlData .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sqlData);
$stmt->execute($params);
$data = $stmt->fetchAll();

$set = $pdo->query("SELECT * FROM settings WHERE id=1")->fetch();
$excelLink = "export_excel.php?" . http_build_query($_GET);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Admin DEF 2026</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .filter-box { background: #f8f9fa; border: 1px solid #ddd; border-radius: 8px; padding: 15px; margin-bottom: 20px; }
    </style>
</head>
<body class="bg-light p-4">

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Dashboard Admin DEF 2026</h1>
        <div class="text-end">
            <span class="badge bg-primary fs-6 me-2">Halo, <?= $_SESSION['admin_name'] ?? 'Admin' ?></span>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </div>
    
    <?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>

    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#data">Data Masuk</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#settings">Pengaturan Sistem</button></li>
    </ul>

    <div class="tab-content bg-white p-4 border border-top-0 rounded-bottom shadow-sm">
        
        <div class="tab-pane fade show active" id="data">
            
            <div class="filter-box">
                <form method="GET" action="">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">Filter Tanggal</label>
                            <input type="date" name="f_tanggal" class="form-control" value="<?= $f_tanggal ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">Filter Aktifitas</label>
                            <select name="f_aktifitas" class="form-select">
                                <option value="">- Semua Aktifitas -</option>
                                <option value="Pembukaan DEF" <?= $f_aktifitas == 'Pembukaan DEF' ? 'selected' : '' ?>>Pembukaan DEF</option>
                                <option value="Pameran Indoor" <?= $f_aktifitas == 'Pameran Indoor' ? 'selected' : '' ?>>Pameran Indoor</option>
                                <option value="Pameran Outdoor" <?= $f_aktifitas == 'Pameran Outdoor' ? 'selected' : '' ?>>Pameran Outdoor</option>
                                <option value="Pentas Seni" <?= $f_aktifitas == 'Pentas Seni' ? 'selected' : '' ?>>Pentas Seni</option>
                                <option value="Senam" <?= $f_aktifitas == 'Senam' ? 'selected' : '' ?>>Senam</option>
                                <option value="Lomba DEF" <?= $f_aktifitas == 'Lomba DEF' ? 'selected' : '' ?>>Lomba DEF</option>
                                <option value="Penutupan DEF" <?= $f_aktifitas == 'Penutupan DEF' ? 'selected' : '' ?>>Penutupan DEF</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">Filter Status</label>
                            <select name="f_status" class="form-select">
                                <option value="">- Semua Status -</option>
                                <option value="Pengunjung" <?= $f_status == 'Pengunjung' ? 'selected' : '' ?>>Pengunjung</option>
                                <option value="Partisipan" <?= $f_status == 'Partisipan' ? 'selected' : '' ?>>Partisipan</option>
                                <option value="Panitia" <?= $f_status == 'Panitia' ? 'selected' : '' ?>>Panitia</option>
                                <option value="OPD" <?= $f_status == 'OPD' ? 'selected' : '' ?>>OPD</option>
                                <option value="Lainnya" <?= $f_status == 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Terapkan Filter</button>
                            <?php if(!empty($f_tanggal) || !empty($f_aktifitas) || !empty($f_status)): ?>
                                <a href="admin.php" class="btn btn-outline-secondary w-100 mt-1 btn-sm">Reset</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="m-0">Total Data: <?= count($data) ?></h5>
                <a href="<?= $excelLink ?>" class="btn btn-success"><i class="bi bi-file-excel"></i> Unduh Excel (Sesuai Filter)</a>
            </div>

            <div class="table-responsive">
                <table id="tableData" class="table table-striped table-hover table-bordered">
                    <thead class="table-primary">
                        <tr>
                            <th>Waktu</th>
                            <th>Nama</th>
                            <th>L/P</th>
                            <th>Instansi</th>
                            <th>WA</th>
                            <th>Aktifitas</th>
                            <th>Status</th>
                            <th>Foto</th>
                            <th>TTD</th>
                            <th class="text-center" width="80">Aksi</th> </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data as $row): ?>
                        <tr>
                            <td class="small"><?= date('d/m H:i', strtotime($row['waktu_input'])) ?></td>
                            <td><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($row['jenis_kelamin']) ?></td>
                            <td><?= htmlspecialchars($row['instansi']) ?></td>
                            <td><?= htmlspecialchars($row['no_wa']) ?></td>
                            <td><?= $row['jenis_aktifitas'] ?></td>
                            <td>
                                <?php 
                                    $badge = 'secondary';
                                    if($row['status'] == 'Panitia') $badge = 'danger';
                                    if($row['status'] == 'Pengunjung') $badge = 'success';
                                    if($row['status'] == 'OPD') $badge = 'warning text-dark';
                                ?>
                                <span class="badge bg-<?= $badge ?>"><?= $row['status'] ?></span>
                            </td>
                            <td><a href="uploads/<?= $row['foto_selfie'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat</a></td>
                            <td><img src="uploads/<?= $row['tanda_tangan'] ?>" height="30"></td>
                            
                            <td class="text-center">
                                <a href="admin.php?hapus_id=<?= $row['id'] ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Apakah Anda yakin ingin menghapus data atas nama <?= $row['nama_lengkap'] ?>? Data yang dihapus tidak bisa dikembalikan.')"
                                   title="Hapus Data">
                                   <i class="bi bi-trash"></i>
                                </a>
                            </td>

                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="settings">
            <form method="POST">
                <div class="row">
                    <div class="col-md-7">
                        <div id="mapAdmin" style="height: 400px; border-radius: 8px; border: 1px solid #ccc;" class="mb-3"></div>
                        <div class="alert alert-info py-1"><small>📍 Geser marker merah untuk menentukan titik pusat lokasi kegiatan.</small></div>
                    </div>
                    <div class="col-md-5">
                        <div class="card p-3 bg-light border-0">
                            <h5 class="mb-3">Koordinat & Radius</h5>
                            <div class="mb-3">
                                <label class="fw-bold small">Latitude</label>
                                <input type="text" name="lat" id="admLat" class="form-control" value="<?= $set['latitude_pusat'] ?>">
                            </div>
                            <div class="mb-3">
                                <label class="fw-bold small">Longitude</label>
                                <input type="text" name="long" id="admLng" class="form-control" value="<?= $set['longitude_pusat'] ?>">
                            </div>
                            <div class="mb-3">
                                <label class="fw-bold small">Radius (Meter)</label>
                                <input type="number" name="radius" class="form-control" value="<?= $set['radius_meter'] ?>">
                            </div>
                            
                            <hr>
                            <h5 class="mb-3">Waktu Operasional</h5>
                            <div class="mb-2">
                                <label class="fw-bold small">Buka Form</label>
                                <input type="datetime-local" name="buka" class="form-control" value="<?= $set['jam_buka'] ?>">
                            </div>
                            <div class="mb-3">
                                <label class="fw-bold small">Tutup Form</label>
                                <input type="datetime-local" name="tutup" class="form-control" value="<?= $set['jam_tutup'] ?>">
                            </div>
                            <button type="submit" name="update_setting" class="btn btn-primary w-100">💾 Simpan Pengaturan</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    $(document).ready(function () {
        $('#tableData').DataTable({
            "order": [[ 0, "desc" ]], // Default urut waktu terbaru
            "columnDefs": [
                { "orderable": false, "targets": 9 }
            ],
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json"
            }
        });
    });

    // --- SETUP PETA ADMIN ---
    var mapAdm = L.map('mapAdmin').setView([<?= $set['latitude_pusat'] ?>, <?= $set['longitude_pusat'] ?>], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(mapAdm);
    var marker = L.marker([<?= $set['latitude_pusat'] ?>, <?= $set['longitude_pusat'] ?>], {draggable: true}).addTo(mapAdm);
    
    // Lingkaran Radius Visual
    var circle = L.circle([<?= $set['latitude_pusat'] ?>, <?= $set['longitude_pusat'] ?>], {
        color: 'red', fillColor: '#f03', fillOpacity: 0.1, radius: <?= $set['radius_meter'] ?>
    }).addTo(mapAdm);

    marker.on('dragend', function(event){
        var position = marker.getLatLng();
        document.getElementById('admLat').value = position.lat;
        document.getElementById('admLng').value = position.lng;
        circle.setLatLng(position); 
    });

    // --- FIX PETA ABU-ABU ---
    var tabPengaturan = document.querySelector('button[data-bs-target="#settings"]');
    tabPengaturan.addEventListener('shown.bs.tab', function (event) {
        setTimeout(function(){ 
            mapAdm.invalidateSize(); 
            mapAdm.panTo(marker.getLatLng()); 
        }, 200);
    });
</script>
</body>
</html>