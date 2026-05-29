<?php
session_start();
require_once '../config/db.php';
cekLogin();

// Ambil semua teknisi aktif beserta posisi terakhir
$teknisi = $conn->query("SELECT * FROM teknisi WHERE status='aktif' ORDER BY nama");
$tek_list = [];
while ($t = $teknisi->fetch_assoc()) $tek_list[] = $t;

// Ambil laporan yang sedang diproses
$laporan_aktif = $conn->query("SELECT l.*, t.nama AS nama_teknisi FROM laporan l
    LEFT JOIN teknisi t ON l.teknisi_id = t.id
    WHERE l.status = 'diproses' ORDER BY l.created_at DESC");
$lap_aktif = [];
while ($l = $laporan_aktif->fetch_assoc()) $lap_aktif[] = $l;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tracking Teknisi - Admin PJU</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css"/>
    <style>
        .teknisi-card {
            background: white;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 12px;
            border: 1.5px solid #e0e0e0;
            cursor: pointer;
            transition: border-color 0.2s;
        }
        .teknisi-card:hover { border-color: #3949ab; }
        .teknisi-card .name { font-weight: 700; font-size: 0.95rem; }
        .teknisi-card .info { font-size: 0.82rem; color: #888; margin-top: 4px; }
        .teknisi-card .dot {
            width: 10px; height: 10px; border-radius: 50%;
            display: inline-block; margin-right: 6px;
        }
        .dot-online { background: #4caf50; }
        .dot-offline { background: #bbb; }
        #tracking-map { height: 600px; border-radius: 10px; }
        .panel-kiri { width: 280px; flex-shrink: 0; }
        .panel-kanan { flex: 1; }
        .update-form { background: #f5f5f5; border-radius: 8px; padding: 14px; margin-top: 12px; }
    </style>
</head>
<body>
<div class="admin-layout">
    <div class="sidebar">
        <div class="sidebar-brand"><span>💡</span> Admin PJU</div>
        <nav>
            <a href="dashboard.php"><span>📊</span> Dashboard</a>
            <a href="laporan.php"><span>📋</span> Laporan</a>
            <a href="teknisi.php"><span>👷</span> Teknisi</a>
            <a href="tracking.php" class="active"><span>🗺️</span> Tracking Teknisi</a>
            <a href="logout.php"><span>🚪</span> Logout</a>
        </nav>
    </div>

    <div class="admin-content">
        <div class="admin-header">
            <h1>🗺️ Tracking Teknisi</h1>
            <span style="color:#888; font-size:0.85rem;">Posisi teknisi diperbarui secara manual</span>
        </div>

        <div style="display:flex; gap:20px; align-items:flex-start;">

            <!-- Panel Kiri: Daftar Teknisi -->
            <div class="panel-kiri">
                <div class="card" style="margin-bottom:0;">
                    <h2>👷 Teknisi Aktif</h2>
                    <?php foreach ($tek_list as $t): ?>
                    <div class="teknisi-card" onclick="focusTeknisi(<?= $t['id'] ?>, <?= $t['latitude'] ?: 'null' ?>, <?= $t['longitude'] ?: 'null' ?>)">
                        <div class="name">
                            <span class="dot <?= $t['latitude'] ? 'dot-online' : 'dot-offline' ?>"></span>
                            <?= htmlspecialchars($t['nama']) ?>
                        </div>
                        <div class="info">
                            📱 <?= htmlspecialchars($t['telepon'] ?: '-') ?><br>
                            <?php if ($t['latitude']): ?>
                            📍 <?= number_format($t['latitude'],4) ?>, <?= number_format($t['longitude'],4) ?><br>
                            🕐 <?= $t['last_update'] ? date('d/m H:i', strtotime($t['last_update'])) : '-' ?>
                            <?php else: ?>
                            📍 <em>Posisi belum diset</em>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <!-- Update Posisi Teknisi -->
                    <div class="update-form">
                        <strong style="font-size:0.9rem;">📍 Update Posisi Teknisi</strong>
                        <form method="POST" action="update_posisi.php" style="margin-top:10px;">
                            <div class="form-group" style="margin-bottom:10px;">
                                <select name="teknisi_id" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #ddd;">
                                    <option value="">Pilih Teknisi</option>
                                    <?php foreach ($tek_list as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom:10px;">
                                <input type="text" name="latitude" id="inp-lat" placeholder="Latitude" required
                                       style="width:100%; padding:8px; border-radius:6px; border:1px solid #ddd;">
                            </div>
                            <div class="form-group" style="margin-bottom:10px;">
                                <input type="text" name="longitude" id="inp-lng" placeholder="Longitude" required
                                       style="width:100%; padding:8px; border-radius:6px; border:1px solid #ddd;">
                            </div>
                            <small style="color:#888; font-size:0.78rem;">Klik peta untuk isi koordinat otomatis</small>
                            <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px;">Update Posisi</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Peta -->
            <div class="panel-kanan">
                <div class="card" style="margin-bottom:20px;">
                    <h2>🗺️ Peta Tracking</h2>
                    <div id="tracking-map"></div>
                    <small style="color:#888; font-size:0.8rem; margin-top:8px; display:block;">
                        🔵 Teknisi &nbsp; 🔴 Laporan Aktif (Diproses)
                    </small>
                </div>

                <!-- Laporan Aktif -->
                <?php if (!empty($lap_aktif)): ?>
                <div class="card">
                    <h2>🔧 Laporan Sedang Diproses</h2>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>#</th><th>Pelapor</th><th>Alamat</th><th>Teknisi</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($lap_aktif as $l): ?>
                                <tr>
                                    <td><?= $l['id'] ?></td>
                                    <td><?= htmlspecialchars($l['nama_pelapor']) ?></td>
                                    <td><?= htmlspecialchars(substr($l['alamat_laporan'],0,50)) ?>...</td>
                                    <td><?= htmlspecialchars($l['nama_teknisi'] ?: '-') ?></td>
                                    <td><a href="detail_laporan.php?id=<?= $l['id'] ?>" class="btn btn-primary btn-sm">Detail</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
<script>
var map = L.map('tracking-map').setView([-6.2088, 106.8456], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(map);

// === SEARCH BOX ===
L.Control.geocoder({
    defaultMarkGeocode: false,
    placeholder: '🔍 Cari lokasi...',
    errorMessage: 'Lokasi tidak ditemukan',
    geocoder: L.Control.Geocoder.nominatim({
        geocodingQueryParams: { countrycodes: 'id', limit: 5 }
    })
})
.on('markgeocode', function(e) {
    var latlng = e.geocode.center;
    map.setView(latlng, 16);
    // Isi input koordinat otomatis saat search
    document.getElementById('inp-lat').value = latlng.lat.toFixed(8);
    document.getElementById('inp-lng').value = latlng.lng.toFixed(8);
    L.popup()
        .setLatLng(latlng)
        .setContent('📍 ' + e.geocode.name)
        .openOn(map);
})
.addTo(map);

// Klik peta untuk isi koordinat
map.on('click', function(e) {
    document.getElementById('inp-lat').value = e.latlng.lat.toFixed(8);
    document.getElementById('inp-lng').value = e.latlng.lng.toFixed(8);
});

// Icon teknisi (biru)
var iconTeknisi = L.divIcon({
    html: '<div style="background:#1565c0;color:white;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;border:2px solid white;box-shadow:0 2px 6px rgba(0,0,0,0.3);">👷</div>',
    className: '', iconSize: [32,32], iconAnchor: [16,16]
});

// Icon laporan (merah)
var iconLaporan = L.divIcon({
    html: '<div style="background:#c62828;color:white;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.9rem;border:2px solid white;box-shadow:0 2px 6px rgba(0,0,0,0.3);">💡</div>',
    className: '', iconSize: [28,28], iconAnchor: [14,14]
});

var teknisiMarkers = {};

// Plot teknisi
var teknisiData = <?= json_encode($tek_list) ?>;
teknisiData.forEach(function(t) {
    if (t.latitude && t.longitude) {
        var m = L.marker([t.latitude, t.longitude], {icon: iconTeknisi})
            .addTo(map)
            .bindPopup('<strong>👷 ' + t.nama + '</strong><br>📱 ' + (t.telepon||'-') + '<br>Update: ' + (t.last_update||'-'));
        teknisiMarkers[t.id] = m;
    }
});

// Plot laporan aktif
var laporanData = <?= json_encode($lap_aktif) ?>;
laporanData.forEach(function(l) {
    L.marker([l.latitude, l.longitude], {icon: iconLaporan})
        .addTo(map)
        .bindPopup('<strong>💡 Laporan #' + l.id + '</strong><br>' + l.nama_pelapor + '<br>' + l.alamat_laporan +
                   '<br>Teknisi: ' + (l.nama_teknisi||'-'));
});

function focusTeknisi(id, lat, lng) {
    if (lat && lng) {
        map.setView([lat, lng], 16);
        if (teknisiMarkers[id]) teknisiMarkers[id].openPopup();
    }
}
</script>
</body>
</html>
