<?php
$host = "localhost";
$user = "aioaomjk_elinktech"; 
$pass = "VBY.lN.nntH~qHoT"; 
$db   = "aioaomjk_db_def2026_dh";
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Memaksa MySQL menggunakan zona waktu WITA (+08:00) untuk koneksi ini
    $pdo->exec("SET time_zone = '+08:00';");
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

date_default_timezone_set('Asia/Makassar'); // Agar sesuai waktu Bali (WITA)

// Fungsi Menghitung Jarak (Haversine Formula)
function hitungJarak($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // Radius bumi dalam meter
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}
?>