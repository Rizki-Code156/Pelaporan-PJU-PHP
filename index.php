<?php
// Halaman Form Laporan Publik
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor PJU Mati - Sistem Pelaporan Lampu Jalan</title>
    <link rel="stylesheet" href="assets/style.css">
    <!-- Leaflet CSS untuk peta -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <!-- Leaflet Geocoder (search lokasi) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css"/>
    <style>
        .hero {
            position: relative;
            color: white;
            padding: 70px 24px;
            text-align: center;
            overflow: hidden;
            /* Foto jalan malam dengan lampu jalan - Unsplash */
            background-image: url('https://images.unsplash.com/photo-1477959858617-67f85cf4f1df?w=1400&q=80');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        /* Overlay gelap agar tulisan tetap terbaca */
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(13, 20, 80, 0.78) 0%,
                rgba(26, 35, 126, 0.70) 100%
            );
            z-index: 0;
        }
        /* Semua konten hero di atas overlay */
        .hero > * {
            position: relative;
            z-index: 1;
        }
        .hero h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.4);
        }
        .hero p {
            opacity: 0.92;
            font-size: 1rem;
            text-shadow: 0 1px 4px rgba(0,0,0,0.3);
        }
        .steps {
            display: flex;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .step {
            flex: 1;
            min-width: 140px;
            background: #e8eaf6;
            border-radius: 10px;
            padding: 16px;
            text-align: center;
        }
        .step .num {
            width: 32px; height: 32px;
            background: #3949ab;
            color: white;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700;
            margin: 0 auto 8px;
        }
        .step p { font-size: 0.85rem; color: #555; }
        .gps-btn {
            background: #e3f2fd;
            border: 1.5px solid #90caf9;
            color: #1565c0;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }
        .gps-btn:hover { background: #bbdefb; }
        .coords-info {
            background: #f5f5f5;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.85rem;
            color: #555;
            margin-bottom: 12px;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="brand"><span>💡</span> Sistem PJU</div>
    <nav>
        <a href="index.php" style="color:white;">🏠 Beranda</a>
        <a href="cek_status.php" style="color:rgba(255,255,255,0.85);">🔍 Cek Status</a>
        <a href="admin/login.php"
           style="background:#fdd835; color:#1a237e; padding:7px 16px; border-radius:8px; font-weight:700; margin-left:8px;">
            🔐 Login Admin
        </a>
    </nav>
</div>

<div class="hero">
    <div style="font-size:3.5rem; margin-bottom:12px; filter:drop-shadow(0 2px 8px rgba(0,0,0,0.4));">💡</div>
    <h1>Lapor Lampu Jalan Mati</h1>
    <p>Sistem Pelaporan PJU (Penerangan Jalan Umum) dengan Lokasi Otomatis</p>
    <p style="margin-top:12px; font-size:0.9rem; opacity:0.85;
              background:rgba(255,255,255,0.12); display:inline-block;
              padding:6px 18px; border-radius:20px; backdrop-filter:blur(4px);">
        ✅ Tidak perlu daftar atau login — langsung isi form di bawah
    </p>
</div>

<div class="container">

    <!-- Langkah-langkah -->
    <div class="steps" style="margin-top:24px;">
        <div class="step">
            <div class="num">1</div>
            <strong>Isi Data</strong>
            <p>Masukkan nama dan nomor telepon Anda</p>
        </div>
        <div class="step">
            <div class="num">2</div>
            <strong>Lokasi GPS</strong>
            <p>Klik tombol GPS untuk deteksi lokasi otomatis</p>
        </div>
        <div class="step">
            <div class="num">3</div>
            <strong>Foto Lampu</strong>
            <p>Upload foto lampu yang mati sebagai bukti</p>
        </div>
        <div class="step">
            <div class="num">4</div>
            <strong>Kirim</strong>
            <p>Laporan diterima dan teknisi akan ditugaskan</p>
        </div>
    </div>

    <!-- Form Laporan -->
    <div class="card">
        <h2>📋 Form Laporan PJU Mati</h2>

        <?php if (isset($_SESSION['sukses'])): ?>
            <div class="alert alert-success">
                ✅ <?= $_SESSION['sukses']; unset($_SESSION['sukses']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                ❌ <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <form action="submit_laporan.php" method="POST" enctype="multipart/form-data" id="formLaporan">

            <div class="form-row">
                <div class="form-group">
                    <label>👤 Nama Pelapor *</label>
                    <input type="text" name="nama_pelapor" placeholder="Nama lengkap Anda" required>
                </div>
                <div class="form-group">
                    <label>📱 Nomor Telepon</label>
                    <input type="tel" name="telepon_pelapor" placeholder="08xxxxxxxxxx">
                </div>
            </div>

            <!-- Lokasi GPS -->
            <div class="form-group">
                <label>📍 Lokasi Lampu Mati *</label>
                <button type="button" class="gps-btn" onclick="ambilLokasi()">
                    🛰️ Deteksi Lokasi Otomatis (GPS)
                </button>
                <div class="coords-info" id="coords-info">
                    Klik tombol di atas untuk mendeteksi lokasi Anda secara otomatis
                </div>
                <input type="hidden" name="latitude" id="latitude" required>
                <input type="hidden" name="longitude" id="longitude" required>
            </div>

            <!-- Peta -->
            <div class="form-group">
                <label>🗺️ Peta Lokasi (klik untuk pin manual)</label>
                <div id="map"></div>
                <small style="color:#888; font-size:0.8rem;">Anda juga bisa klik langsung di peta untuk menentukan lokasi</small>
            </div>

            <div class="form-group">
                <label>🏠 Alamat Lengkap *</label>
                <input type="text" name="alamat_laporan" id="alamat_laporan"
                       placeholder="Contoh: Jl. Sudirman No. 10, RT 01/RW 02, Kelurahan..." required>
            </div>

            <div class="form-group">
                <label>📝 Deskripsi Kerusakan</label>
                <textarea name="deskripsi" placeholder="Jelaskan kondisi lampu yang mati (sudah berapa lama, kondisi tiang, dll)"></textarea>
            </div>

            <!-- Upload Foto -->
            <div class="form-group">
                <label>📷 Foto Lampu Mati</label>

                <!-- 3 tombol: kamera webcam, kamera HP, galeri -->
                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:12px;">
                    <button type="button" onclick="bukaKamera()" style="
                        display:inline-flex; align-items:center; gap:8px;
                        background:#1565c0; color:white;
                        padding:10px 18px; border-radius:8px;
                        cursor:pointer; font-weight:600; font-size:0.9rem; border:none;">
                        📸 Buka Kamera
                    </button>

                    <label for="foto-galeri" style="
                        display:inline-flex; align-items:center; gap:8px;
                        background:#546e7a; color:white;
                        padding:10px 18px; border-radius:8px;
                        cursor:pointer; font-weight:600; font-size:0.9rem;">
                        🖼️ Pilih dari Galeri
                    </label>
                    <input type="file" id="foto-galeri" accept="image/*"
                           style="display:none" onchange="pilihanFoto(this)">
                </div>

                <!-- Input asli yang dikirim ke server -->
                <input type="file" name="foto" id="foto-input" accept="image/*" style="display:none">

                <!-- Modal Kamera -->
                <div id="modal-kamera" style="display:none; position:fixed; inset:0; z-index:9999;
                     background:rgba(0,0,0,0.85); align-items:center; justify-content:center;">
                    <div style="background:white; border-radius:16px; padding:20px;
                                max-width:520px; width:95%; text-align:center;">
                        <h3 style="margin-bottom:14px; color:#1a237e;">📸 Ambil Foto</h3>

                        <!-- Live video -->
                        <video id="kamera-video" autoplay playsinline
                               style="width:100%; border-radius:10px; background:#000; max-height:320px;"></video>

                        <!-- Canvas tersembunyi untuk capture -->
                        <canvas id="kamera-canvas" style="display:none;"></canvas>

                        <!-- Error kamera -->
                        <div id="kamera-error" style="display:none; color:#c62828;
                             background:#ffebee; padding:12px; border-radius:8px; margin-top:10px; font-size:0.9rem;"></div>

                        <div style="display:flex; gap:10px; justify-content:center; margin-top:14px; flex-wrap:wrap;">
                            <button type="button" onclick="jepretFoto()" id="btn-jepret" style="
                                background:#2e7d32; color:white; border:none;
                                padding:11px 28px; border-radius:8px;
                                font-size:1rem; font-weight:700; cursor:pointer;">
                                📷 Jepret
                            </button>
                            <button type="button" onclick="gantiKamera()" id="btn-ganti-kamera" style="
                                background:#e3f2fd; color:#1565c0; border:1.5px solid #90caf9;
                                padding:11px 18px; border-radius:8px;
                                font-size:0.9rem; font-weight:600; cursor:pointer;">
                                🔄 Ganti Kamera
                            </button>
                            <button type="button" onclick="tutupKamera()" style="
                                background:#f5f5f5; color:#555; border:1.5px solid #ddd;
                                padding:11px 18px; border-radius:8px;
                                font-size:0.9rem; font-weight:600; cursor:pointer;">
                                ✕ Tutup
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Preview hasil foto -->
                <div style="margin-top:8px; position:relative; display:inline-block;">
                    <img id="foto-preview" src="" alt="Preview foto"
                         style="max-width:100%; max-height:220px; border-radius:10px;
                                border:2px solid #ddd; display:none;">
                    <button type="button" onclick="hapusFoto()" id="btn-hapus-foto"
                            style="display:none; position:absolute; top:6px; right:6px;
                                   background:rgba(0,0,0,0.6); color:white; border:none;
                                   border-radius:50%; width:28px; height:28px;
                                   cursor:pointer; font-size:0.9rem; line-height:28px; text-align:center;">✕</button>
                </div>

                <small style="color:#888; font-size:0.8rem; display:block; margin-top:6px;">
                    "Buka Kamera" menggunakan webcam/kamera HP langsung di browser. Format JPG/PNG, maks 5MB.
                </small>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">
                🚀 Kirim Laporan
            </button>
        </form>
    </div>

    <!-- Cek Status Laporan -->
    <div class="card">
        <h2>🔍 Cek Status Laporan</h2>        <p style="color:#666; margin-bottom:16px;">Masukkan nomor telepon yang digunakan saat melapor</p>
        <form action="cek_status.php" method="GET">
            <div class="form-row">
                <div class="form-group">
                    <input type="tel" name="telepon" placeholder="Nomor telepon pelapor" required>
                </div>
                <div style="padding-top:0px;">
                    <button type="submit" class="btn btn-secondary">Cek Status</button>
                </div>
            </div>
        </form>
    </div>

    <p style="text-align:center; color:#aaa; font-size:0.82rem; margin-bottom:30px;">
        Sistem Pelaporan PJU &copy; <?= date('Y') ?>
    </p>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<!-- Leaflet Geocoder -->
<script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
<script>
// Inisialisasi peta
var map = L.map('map').setView([-6.2088, 106.8456], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
}).addTo(map);

// === SEARCH BOX ===
var geocoder = L.Control.geocoder({
    defaultMarkGeocode: false,
    placeholder: '🔍 Cari lokasi...',
    errorMessage: 'Lokasi tidak ditemukan',
    geocoder: L.Control.Geocoder.nominatim({
        geocodingQueryParams: { countrycodes: 'id', limit: 5 }
    })
})
.on('markgeocode', function(e) {
    var latlng = e.geocode.center;
    setMarker(latlng.lat, latlng.lng);
    // Isi alamat dari hasil search
    document.getElementById('alamat_laporan').value = e.geocode.name;
})
.addTo(map);

var marker = null;

function setMarker(lat, lng) {
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng], {draggable: true}).addTo(map);
    marker.on('dragend', function(e) {
        var pos = e.target.getLatLng();
        updateKoordinat(pos.lat, pos.lng);
        // Reverse geocode saat marker di-drag
        reverseGeocode(pos.lat, pos.lng);
    });
    map.setView([lat, lng], 16);
    updateKoordinat(lat, lng);
}

function updateKoordinat(lat, lng) {
    document.getElementById('latitude').value = lat.toFixed(8);
    document.getElementById('longitude').value = lng.toFixed(8);
    document.getElementById('coords-info').innerHTML =
        '✅ Koordinat: <strong>' + lat.toFixed(6) + ', ' + lng.toFixed(6) + '</strong>';
}

function reverseGeocode(lat, lng) {
    fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + lat + '&lon=' + lng)
        .then(r => r.json())
        .then(data => {
            if (data.display_name) {
                document.getElementById('alamat_laporan').value = data.display_name;
            }
        }).catch(() => {});
}

// Klik peta untuk pin manual
map.on('click', function(e) {
    setMarker(e.latlng.lat, e.latlng.lng);
    reverseGeocode(e.latlng.lat, e.latlng.lng);
});

// Ambil lokasi GPS otomatis
function ambilLokasi() {
    var info = document.getElementById('coords-info');
    info.innerHTML = '⏳ Mendeteksi lokasi GPS...';
    if (!navigator.geolocation) {
        info.innerHTML = '❌ Browser tidak mendukung GPS. Gunakan search atau klik peta.';
        return;
    }
    navigator.geolocation.getCurrentPosition(
        function(pos) {
            var lat = pos.coords.latitude;
            var lng = pos.coords.longitude;
            setMarker(lat, lng);
            reverseGeocode(lat, lng);
        },
        function(err) {
            info.innerHTML = '❌ Gagal mendapatkan lokasi. Gunakan search atau klik peta.';
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
}

// ===== FOTO: Kamera webcam & galeri =====
var streamKamera = null;
var daftarKamera = [];
var indexKamera  = 0;

async function bukaKamera() {
    var modal  = document.getElementById('modal-kamera');
    var video  = document.getElementById('kamera-video');
    var errBox = document.getElementById('kamera-error');
    errBox.style.display = 'none';
    modal.style.display  = 'flex';

    // Ambil daftar kamera yang tersedia
    try {
        var devices = await navigator.mediaDevices.enumerateDevices();
        daftarKamera = devices.filter(d => d.kind === 'videoinput');
    } catch(e) { daftarKamera = []; }

    // Sembunyikan tombol ganti kamera jika hanya 1
    document.getElementById('btn-ganti-kamera').style.display =
        daftarKamera.length > 1 ? 'inline-block' : 'none';

    mulaiStream();
}

async function mulaiStream() {
    var video  = document.getElementById('kamera-video');
    var errBox = document.getElementById('kamera-error');

    // Hentikan stream lama jika ada
    if (streamKamera) {
        streamKamera.getTracks().forEach(t => t.stop());
    }

    var constraints = { video: true, audio: false };
    // Jika ada beberapa kamera, pilih berdasarkan index
    if (daftarKamera.length > 0) {
        constraints.video = { deviceId: { exact: daftarKamera[indexKamera].deviceId } };
    }

    try {
        streamKamera = await navigator.mediaDevices.getUserMedia(constraints);
        video.srcObject = streamKamera;
        errBox.style.display = 'none';
    } catch(err) {
        var pesan = '❌ Tidak bisa mengakses kamera.';
        if (err.name === 'NotAllowedError')  pesan = '❌ Izin kamera ditolak. Izinkan akses kamera di browser Anda.';
        if (err.name === 'NotFoundError')    pesan = '❌ Kamera tidak ditemukan di perangkat ini.';
        if (err.name === 'NotReadableError') pesan = '❌ Kamera sedang digunakan aplikasi lain.';
        errBox.textContent  = pesan;
        errBox.style.display = 'block';
        document.getElementById('btn-jepret').disabled = true;
    }
}

function gantiKamera() {
    if (daftarKamera.length < 2) return;
    indexKamera = (indexKamera + 1) % daftarKamera.length;
    mulaiStream();
}

function jepretFoto() {
    var video  = document.getElementById('kamera-video');
    var canvas = document.getElementById('kamera-canvas');
    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);

    // Konversi canvas ke Blob lalu ke File
    canvas.toBlob(function(blob) {
        var file = new File([blob], 'foto_kamera_' + Date.now() + '.jpg', { type: 'image/jpeg' });

        // Masukkan ke input file
        var dt = new DataTransfer();
        dt.items.add(file);
        document.getElementById('foto-input').files = dt.files;

        // Tampilkan preview
        var preview  = document.getElementById('foto-preview');
        var btnHapus = document.getElementById('btn-hapus-foto');
        preview.src  = canvas.toDataURL('image/jpeg');
        preview.style.display  = 'block';
        btnHapus.style.display = 'block';

        tutupKamera();
    }, 'image/jpeg', 0.92);
}

function tutupKamera() {
    if (streamKamera) {
        streamKamera.getTracks().forEach(t => t.stop());
        streamKamera = null;
    }
    document.getElementById('modal-kamera').style.display = 'none';
    document.getElementById('kamera-video').srcObject = null;
    document.getElementById('btn-jepret').disabled = false;
}

// Pilih dari galeri/file
function pilihanFoto(input) {
    if (!input.files || !input.files[0]) return;
    var file = input.files[0];
    var dt   = new DataTransfer();
    dt.items.add(file);
    document.getElementById('foto-input').files = dt.files;

    var reader = new FileReader();
    reader.onload = function(e) {
        var preview  = document.getElementById('foto-preview');
        var btnHapus = document.getElementById('btn-hapus-foto');
        preview.src  = e.target.result;
        preview.style.display  = 'block';
        btnHapus.style.display = 'block';
    };
    reader.readAsDataURL(file);
}

function hapusFoto() {
    document.getElementById('foto-preview').src = '';
    document.getElementById('foto-preview').style.display  = 'none';
    document.getElementById('btn-hapus-foto').style.display = 'none';
    document.getElementById('foto-input').value  = '';
    document.getElementById('foto-galeri').value = '';
}

// Tutup modal kamera jika klik di luar
document.getElementById('modal-kamera').addEventListener('click', function(e) {
    if (e.target === this) tutupKamera();
});

// Validasi form sebelum submit
document.getElementById('formLaporan').addEventListener('submit', function(e) {
    var lat = document.getElementById('latitude').value;
    var lng = document.getElementById('longitude').value;
    if (!lat || !lng) {
        e.preventDefault();
        alert('⚠️ Harap tentukan lokasi terlebih dahulu menggunakan GPS, search, atau klik peta.');
    }
});
</script>
</body>
</html>
