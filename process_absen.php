<?php
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid Access']);
    exit;
}

// 1. Cek Setting & Waktu
$stmt = $pdo->query("SELECT * FROM settings WHERE id=1");
$setting = $stmt->fetch();
$now = date('Y-m-d H:i:s');

if ($now < $setting['jam_buka'] || $now > $setting['jam_tutup']) {
    echo json_encode(['success' => false, 'message' => 'Formulir belum dibuka atau sudah ditutup.']);
    exit;
}

// 2. Validasi Jarak (Server Side - PENTING)
$jarak = hitungJarak($_POST['lat_user'], $_POST['long_user'], $setting['latitude_pusat'], $setting['longitude_pusat']);
if ($jarak > $setting['radius_meter']) {
    echo json_encode(['success' => false, 'message' => 'Validasi Gagal: Lokasi Anda di luar jangkauan radius (Detected: '.round($jarak).'m).']);
    exit;
}

// 3. Proses Upload & Kompresi Foto
$targetDir = "uploads/";
if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);

$fileName = uniqid() . '.jpg';
$targetFilePath = $targetDir . $fileName;

if(!empty($_FILES["foto"]["name"])){
    $allowTypes = array('jpg','png','jpeg');
    $fileType = pathinfo($_FILES["foto"]["name"], PATHINFO_EXTENSION);
    
    if(in_array(strtolower($fileType), $allowTypes)){
        $tempFile = $_FILES["foto"]["tmp_name"];
        
        // LOGIKA KOMPRESI: Load gambar, resize jika perlu, simpan kualitas rendah
        list($width, $height) = getimagesize($tempFile);
        $newWidth = 600; // Resize width ke 600px agar size kecil
        $newHeight = ($height / $width) * $newWidth;
        
        $thumb = imagecreatetruecolor($newWidth, $newHeight);
        
        if($fileType == 'png') $source = imagecreatefrompng($tempFile);
        else $source = imagecreatefromjpeg($tempFile);
        
        imagecopyresized($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Simpan dengan kualitas 60% (akan mengejar target < 100kb)
        imagejpeg($thumb, $targetFilePath, 60); 
    }
}

// 4. Proses Tanda Tangan (Base64 to Image)
$ttdData = $_POST['ttd_image'];
$ttdData = str_replace('data:image/png;base64,', '', $ttdData);
$ttdData = str_replace(' ', '+', $ttdData);
$ttdName = 'ttd_'.uniqid().'.png';
file_put_contents($targetDir.$ttdName, base64_decode($ttdData));

// 5. Simpan Database
try {
    // Tambahkan jenis_kelamin pada query INSERT dan juga tambah satu tanda tanya (?) di VALUES
    $sql = "INSERT INTO attendance (tanggal, nama_lengkap, instansi, no_wa, jenis_kelamin, jenis_aktifitas, status, foto_selfie, tanda_tangan, latitude_user, longitude_user) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $_POST['tanggal'], 
        $_POST['nama'], 
        $_POST['instansi'], 
        $_POST['wa'], 
        $_POST['jenis_kelamin'], // Menangkap data dropdown
        $_POST['aktifitas'], 
        $_POST['status'], 
        $fileName, 
        $ttdName,
        $_POST['lat_user'],
        $_POST['long_user']
    ]);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>