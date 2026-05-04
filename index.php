<?php
require 'db.php';

// Ambil setting
$stmt = $pdo->query("SELECT * FROM settings WHERE id=1");
$setting = $stmt->fetch();

$sekarang = date('Y-m-d H:i:s');
$buka = $setting['jam_buka'];
$tutup = $setting['jam_tutup'];

// Cek Status Form
$is_open = ($sekarang >= $buka && $sekarang <= $tutup);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi DEF 2026</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #f4f6f9; }
        /* Hero section dipercantik agar logo terlihat jelas */
        .hero { 
            background: linear-gradient(135deg, #0d6efd, #0dcaf0); 
            color: white; 
            padding: 2.5rem 0; /* Padding ditambah sedikit */
            margin-bottom: 2rem; 
            border-radius: 0 0 30px 30px; /* Lengkungan diperhalus */
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        #map { height: 250px; border-radius: 10px; margin-bottom: 15px; border: 2px solid #ddd; }
        canvas { border: 2px dashed #ccc; border-radius: 10px; width: 100%; height: 200px; background: #fff; cursor: crosshair;}
        
        /* Efek bayangan pada logo agar kontras dengan background biru */
        .logo-pemkot {
            filter: drop-shadow(0px 4px 6px rgba(0,0,0,0.2));
            transition: transform 0.3s;
        }
        .logo-pemkot:hover { transform: scale(1.05); }
    </style>
</head>
<body>

<div class="hero text-center">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/6/65/Lambang_Kota_Denpasar_%281%29.png/1280px-Lambang_Kota_Denpasar_%281%29.png" 
         alt="Logo Kota Denpasar" 
         width="90" 
         class="mb-3 logo-pemkot img-fluid">
    
    <h3 class="fw-bold">DENPASAR EDUCATION FESTIVAL</h3>
    <h3 class="fw-light">-: TAHUN 2026 :-</h3>
    <p class="opacity-75">Sistem Presensi Digital untuk Pengunjung dan Stakeholder</p>
</div>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow border-0"> <div class="card-body p-4"> <?php if ($is_open): ?>
                        <form id="formAbsensi" enctype="multipart/form-data">
                            <input type="hidden" id="lat_user" name="lat_user">
                            <input type="hidden" id="long_user" name="long_user">
                            <input type="hidden" name="tanggal" value="<?= date('Y-m-d') ?>">

                            <div class="alert alert-primary py-2 d-flex align-items-center">
                                <span class="me-2">🕒</span> 
                                <small>Form ditutup otomatis: <b><?= date('d M Y H:i', strtotime($tutup)) ?> WITA</b></small>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Lokasi Anda</label>
                                <div id="map"></div>
                                <div id="lokasiStatus" class="alert alert-secondary py-1 mt-2 small">Mendeteksi lokasi...</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="nama" placeholder="Contoh: I Made Bagus Wibawa" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Jenis Kelamin</label>
                                <select class="form-select" name="jenis_kelamin" required>
                                    <option value="">- Pilih Jenis Kelamin -</option>
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Instansi</label>
                                <input type="text" class="form-control" name="instansi" placeholder="Contoh: SD Negeri 28 Dangin Puri" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nomor WhatsApp</label>
                                <input type="number" class="form-control" name="wa" placeholder="081xxxx" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Jenis Aktifitas</label>
                                <select class="form-select" name="aktifitas" required>
                                    <option value="">Pilih Aktifitas</option>
                                    <option value="Pembukaan DEF">Pembukaan DEF</option>
                                    <option value="Pameran Indoor">Pameran Indoor</option>
                                    <option value="Pameran Outdoor">Pameran Outdoor</option>
                                    <option value="Pentas Seni">Pentas Seni</option>
                                    <option value="Senam">Senam</option>
                                    <option value="Lomba DEF">Lomba DEF</option>
                                    <option value="Penutupan DEF">Penutupan DEF</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status" required>
                                    <option value="Pengunjung">Pengunjung</option>
                                    <option value="Partisipan">Partisipan</option>
                                    <option value="Panitia">Panitia</option>
                                    <option value="OPD">OPD</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Foto Selfie</label>
    
                                <div id="preview-container" class="mb-3 text-center d-none">
                                    <img id="foto-preview" src="" class="img-fluid rounded shadow-sm" style="max-height: 250px; border: 2px solid #0d6efd;">
                                        <button type="button" class="btn btn-sm btn-danger mt-2" onclick="resetFoto()">Hapus & Ulangi</button>
                                </div>

                                <div id="upload-buttons" class="row g-2">
                                    <div class="col-6">
                                        <button type="button" class="btn btn-outline-primary w-100 py-3" onclick="document.getElementById('cameraInput').click()">
                                            <div class="fs-1">📸</div>
                                            <small class="fw-bold">Ambil Foto</small>
                                        </button>
                                    </div>
                                    <div class="col-6">
                                        <button type="button" class="btn btn-outline-secondary w-100 py-3" onclick="document.getElementById('galleryInput').click()">
                                            <div class="fs-1">🖼️</div>
                                            <small class="fw-bold">Dari Galeri</small>
                                        </button>
                                    </div>
                                </div>

                                <input type="file" id="cameraInput" accept="image/*" capture="user" class="d-none" onchange="handleFileSelect(this)">
    
                                <input type="file" id="galleryInput" accept="image/*" class="d-none" onchange="handleFileSelect(this)">
    
                                <input type="file" name="foto" id="finalFotoInput" class="d-none">
    
                                <div class="form-text mt-2">Pastikan wajah terlihat jelas dengan latar belakang kegiatan DEF 2026.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Tanda Tangan</label>
                                <canvas id="signature-pad"></canvas>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-1 w-100" id="clear-pad">Hapus & Ulangi Tanda Tangan</button>
                                <input type="hidden" name="ttd_image" id="ttd_image">
                            </div>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-primary btn-lg fw-bold" id="btnSubmit" disabled>
                                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                    Kirim Daftar Hadir
                                </button>
                            </div>
                        </form>

                    <?php else: ?>
                        <div class="text-center py-5">
                            <h1 style="font-size: 4rem;">🚫</h1>
                            <h3 class="fw-bold mt-2">Formulir Presensi Ditutup</h3>
                            <p class="text-muted">
                                Saat ini bukan jam operasional presensi.<br>
                                Jadwal Buka: <b><?= date('d M Y H:i', strtotime($buka)) ?> WITA</b><br>
                                Jadwal Tutup: <b><?= date('d M Y H:i', strtotime($tutup)) ?> WITA</b>
                            </p>
                            <a href="" class="btn btn-outline-primary mt-3">Refresh Halaman</a>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
            
            <div class="text-center mt-4 text-muted small">
                &copy; 2026 Dinas Pendidikan Kepemudaan dan Olahraga<br>Kota Denpasar
            </div>
            
        </div>
    </div>
</div>

<?php if ($is_open): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script>
    // --- SIGNATURE PAD ---
    const canvas = document.getElementById('signature-pad');
    function resizeCanvas() {
        const ratio =  Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;
        canvas.getContext("2d").scale(ratio, ratio);
    }
    window.onresize = resizeCanvas;
    resizeCanvas();
    const signaturePad = new SignaturePad(canvas);
    document.getElementById('clear-pad').addEventListener('click', () => signaturePad.clear());

    // --- GEOLOCATION LOGIC ---
    const targetLat = <?= $setting['latitude_pusat'] ?>;
    const targetLng = <?= $setting['longitude_pusat'] ?>;
    const maxRadius = <?= $setting['radius_meter'] ?>;
    
    // Inisialisasi Peta
    const map = L.map('map').setView([targetLat, targetLng], 15);
    
    // Tile Layer HTTPS (Wajib untuk Chrome/Android terbaru)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    
    // Zona Hijau (Area Absensi)
    L.circle([targetLat, targetLng], {
        color: 'green', 
        fillColor: '#28a745', 
        fillOpacity: 0.2, 
        radius: maxRadius
    }).addTo(map);

    function onLocationFound(e) {
        const distance = e.latlng.distanceTo([targetLat, targetLng]);
        document.getElementById('lat_user').value = e.latlng.lat;
        document.getElementById('long_user').value = e.latlng.lng;

        // Marker User
        L.marker(e.latlng).addTo(map).bindPopup("Posisi Anda").openPopup();

        // Garis penghubung (Visualisasi jarak)
        L.polyline([[targetLat, targetLng], e.latlng], {color: 'blue', dashArray: '5, 10', weight: 2}).addTo(map);

        const statusDiv = document.getElementById('lokasiStatus');
        const btn = document.getElementById('btnSubmit');

        if(distance <= maxRadius) {
            statusDiv.className = 'alert alert-success mt-2 d-flex align-items-center';
            statusDiv.innerHTML = `<span class="fs-4 me-2">✅</span> <div><b>Lokasi Valid!</b><br>Jarak ke lokasi: ${Math.round(distance)} meter.</div>`;
            btn.disabled = false;
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
        } else {
            statusDiv.className = 'alert alert-danger mt-2 d-flex align-items-center';
            statusDiv.innerHTML = `<span class="fs-4 me-2">❌</span> <div><b>Lokasi Terlalu Jauh!</b><br>Jarak: ${Math.round(distance)}m (Maksimal ${maxRadius}m).<br>Silakan mendekat ke lokasi acara.</div>`;
            btn.disabled = true;
            Swal.fire({
                icon: 'warning',
                title: 'Di Luar Jangkauan',
                text: `Posisi Anda ${Math.round(distance)} meter dari lokasi acara. Maksimal radius adalah ${maxRadius} meter.`,
                confirmButtonText: 'Cek Lokasi Lagi'
            });
        }
    }

    function onLocationError(e) {
        let msg = "Gagal mendeteksi lokasi.";
        if(e.code === 1) msg = "Akses lokasi ditolak. Mohon <b>IZINKAN (Allow)</b> GPS di browser Anda.";
        else if(e.code === 2) msg = "Sinyal GPS lemah. Coba pindah ke area terbuka.";
        else if(window.isSecureContext === false) msg = "Wajib akses menggunakan HTTPS.";
        
        document.getElementById('lokasiStatus').className = 'alert alert-danger mt-2';
        document.getElementById('lokasiStatus').innerHTML = `⚠️ ${msg}`;
        
        Swal.fire({
            icon: 'error',
            title: 'GPS Error',
            html: msg
        });
    }

    // Mulai tracking lokasi
    map.locate({setView: true, maxZoom: 18, enableHighAccuracy: true});
    map.on('locationfound', onLocationFound);
    map.on('locationerror', onLocationError);

    // --- LOGIKA FOTO SELFIE (2 OPSI) ---
    function handleFileSelect(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            
            // 1. Pindahkan file ke Input Utama (finalFotoInput) agar terkirim saat submit
            // Kita perlu "mengkloning" file list karena input file bersifat read-only
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            document.getElementById('finalFotoInput').files = dataTransfer.files;

            // 2. Tampilkan Preview
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('foto-preview').src = e.target.result;
                document.getElementById('preview-container').classList.remove('d-none'); // Munculkan preview
                document.getElementById('upload-buttons').classList.add('d-none'); // Sembunyikan tombol
            }
            reader.readAsDataURL(file);
        }
    }

    function resetFoto() {
        // Reset semua input
        document.getElementById('cameraInput').value = '';
        document.getElementById('galleryInput').value = '';
        document.getElementById('finalFotoInput').value = '';
        
        // Kembalikan tampilan tombol
        document.getElementById('preview-container').classList.add('d-none');
        document.getElementById('upload-buttons').classList.remove('d-none');
    }
    
    // --- SUBMIT HANDLE ---
    document.getElementById('formAbsensi').addEventListener('submit', function(e){
        e.preventDefault();
        
        if (signaturePad.isEmpty()) { 
            Swal.fire('Belum Tanda Tangan', 'Silakan tanda tangan pada kotak yang tersedia.', 'warning'); 
            return; 
        }

        // 2. VALIDASI FOTO (TAMBAHKAN INI PAK)
        // Cek apakah input file final sudah terisi atau belum
        const fotoInput = document.getElementById('finalFotoInput');
        if (fotoInput.files.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Foto Kosong',
                text: 'Mohon ambil foto selfie atau pilih dari galeri terlebih dahulu.'
            });
            // Scroll ke bagian tombol foto agar user sadar
            document.getElementById('upload-buttons').scrollIntoView({behavior: 'smooth', block: 'center'});
            return; // Stop proses, jangan kirim data
        }
        
        document.getElementById('ttd_image').value = signaturePad.toDataURL();
        const btn = document.getElementById('btnSubmit');
        const spinner = btn.querySelector('.spinner-border');
        
        // UI Loading State
        btn.disabled = true;
        spinner.classList.remove('d-none');
        btn.childNodes[2].textContent = " Sedang Mengirim..."; // Update text button
        
        const formData = new FormData(this);

        fetch('process_absen.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Terima kasih, kehadiran Anda telah tercatat.',
                    confirmButtonColor: '#0d6efd'
                }).then(() => location.reload());
            } else {
                Swal.fire('Gagal', data.message, 'error');
                // Reset Button
                btn.disabled = false;
                spinner.classList.add('d-none');
                btn.childNodes[2].textContent = " Kirim Daftar Hadir";
            }
        })
        .catch(err => {
            Swal.fire('Error', 'Terjadi kesalahan koneksi server.', 'error');
            btn.disabled = false;
            spinner.classList.add('d-none');
            btn.childNodes[2].textContent = " Kirim Daftar Hadir";
        });
    });
</script>
<?php endif; ?>

</body>
</html>