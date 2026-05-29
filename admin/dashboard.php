<?php
session_start();
require_once '../config/db.php';
cekLogin();

// Statistik
$total      = $conn->query("SELECT COUNT(*) AS n FROM laporan")->fetch_assoc()['n'];
$menunggu   = $conn->query("SELECT COUNT(*) AS n FROM laporan WHERE status='menunggu'")->fetch_assoc()['n'];
$diproses   = $conn->query("SELECT COUNT(*) AS n FROM laporan WHERE status='diproses'")->fetch_assoc()['n'];
$selesai    = $conn->query("SELECT COUNT(*) AS n FROM laporan WHERE status='selesai'")->fetch_assoc()['n'];
$ditolak    = $conn->query("SELECT COUNT(*) AS n FROM laporan WHERE status='ditolak'")->fetch_assoc()['n'];
$teknisi_aktif = $conn->query("SELECT COUNT(*) AS n FROM teknisi WHERE status='aktif'")->fetch_assoc()['n'];

// Laporan terbaru
$laporan_baru = $conn->query("SELECT l.*, t.nama AS nama_teknisi FROM laporan l
    LEFT JOIN teknisi t ON l.teknisi_id = t.id
    ORDER BY l.created_at DESC LIMIT 8");

// Data grafik per bulan (6 bulan terakhir)
$grafik_data = [];
for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $jml   = $conn->query("SELECT COUNT(*) AS n FROM laporan WHERE DATE_FORMAT(created_at,'%Y-%m')='$bulan'")->fetch_assoc()['n'];
    $grafik_data[] = ['label' => $label, 'jumlah' => (int)$jml];
}

// Semua laporan untuk peta
$semua_laporan = $conn->query("SELECT id, nama_pelapor, alamat_laporan, latitude, longitude, status FROM laporan");
$peta_data = [];
while ($row = $semua_laporan->fetch_assoc()) $peta_data[] = $row;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem PJU</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="admin-layout">

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand"><span>💡</span> Admin PJU</div>
        <nav>
            <a href="dashboard.php" class="active"><span>📊</span> Dashboard</a>
            <a href="laporan.php"><span>📋</span> Laporan</a>
            <a href="teknisi.php"><span>👷</span> Teknisi</a>
            <a href="tracking.php"><span>🗺️</span> Tracking Teknisi</a>
            <a href="logout.php" style="margin-top:auto;"><span>🚪</span> Logout</a>
        </nav>
    </div>

    <!-- Konten -->
    <div class="admin-content">
        <div class="admin-header">
            <h1>📊 Dashboard</h1>
            <span style="color:#888; font-size:0.9rem;">Halo, <?= htmlspecialchars($_SESSION['admin_nama']) ?></span>
        </div>

        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card stat-orange">
                <div class="icon">⏳</div>
                <div class="info">
                    <div class="number"><?= $menunggu ?></div>
                    <div class="label">Menunggu</div>
                </div>
            </div>
            <div class="stat-card stat-blue">
                <div class="icon">🔧</div>
                <div class="info">
                    <div class="number"><?= $diproses ?></div>
                    <div class="label">Diproses</div>
                </div>
            </div>
            <div class="stat-card stat-green">
                <div class="icon">✅</div>
                <div class="info">
                    <div class="number"><?= $selesai ?></div>
                    <div class="label">Selesai</div>
                </div>
            </div>
            <div class="stat-card stat-red">
                <div class="icon">❌</div>
                <div class="info">
                    <div class="number"><?= $ditolak ?></div>
                    <div class="label">Ditolak</div>
                </div>
            </div>
            <div class="stat-card stat-blue">
                <div class="icon">📋</div>
                <div class="info">
                    <div class="number"><?= $total ?></div>
                    <div class="label">Total Laporan</div>
                </div>
            </div>
            <div class="stat-card stat-green">
                <div class="icon">👷</div>
                <div class="info">
                    <div class="number"><?= $teknisi_aktif ?></div>
                    <div class="label">Teknisi Aktif</div>
                </div>
            </div>
        </div>

        <!-- Grafik & Peta -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px;">
            <!-- Grafik -->
            <div class="card" style="margin-bottom:0;">
                <h2>📈 Grafik Laporan 6 Bulan Terakhir</h2>
                <div class="chart-wrap">
                    <canvas id="grafikLaporan"></canvas>
                </div>
            </div>
            <!-- Grafik Donut Status -->
            <div class="card" style="margin-bottom:0;">
                <h2>🍩 Distribusi Status</h2>
                <div class="chart-wrap">
                    <canvas id="grafikStatus"></canvas>
                </div>
            </div>
        </div>

        <!-- Peta Semua Laporan -->
        <div class="card">
            <h2>🗺️ Peta Lokasi Laporan</h2>
            <div id="map-admin"></div>
        </div>

        <!-- Laporan Terbaru -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                <h2 style="margin-bottom:0; border:none; padding:0;">📋 Laporan Terbaru</h2>
                <a href="laporan.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Pelapor</th>
                            <th>Alamat</th>
                            <th>Teknisi</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($l = $laporan_baru->fetch_assoc()): ?>
                        <tr>
                            <td><?= $l['id'] ?></td>
                            <td><?= htmlspecialchars($l['nama_pelapor']) ?></td>
                            <td style="max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                <?= htmlspecialchars($l['alamat_laporan']) ?>
                            </td>
                            <td><?= $l['nama_teknisi'] ? htmlspecialchars($l['nama_teknisi']) : '<span style="color:#aaa">-</span>' ?></td>
                            <td><span class="badge badge-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
                            <td><?= date('d/m/Y', strtotime($l['created_at'])) ?></td>
                            <td>
                                <a href="detail_laporan.php?id=<?= $l['id'] ?>" class="btn btn-primary btn-sm">Detail</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
<script>
// Grafik Laporan Bulanan
var ctx1 = document.getElementById('grafikLaporan').getContext('2d');
new Chart(ctx1, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($grafik_data, 'label')) ?>,
        datasets: [{
            label: 'Jumlah Laporan',
            data: <?= json_encode(array_column($grafik_data, 'jumlah')) ?>,
            backgroundColor: 'rgba(57, 73, 171, 0.7)',
            borderColor: '#3949ab',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});

// Grafik Donut Status
var ctx2 = document.getElementById('grafikStatus').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Menunggu', 'Diproses', 'Selesai', 'Ditolak'],
        datasets: [{
            data: [<?= $menunggu ?>, <?= $diproses ?>, <?= $selesai ?>, <?= $ditolak ?>],
            backgroundColor: ['#ff9800','#2196f3','#4caf50','#f44336'],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});

// Peta
var map = L.map('map-admin').setView([-6.2088, 106.8456], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(map);

// === SEARCH BOX ===
L.Control.geocoder({
    defaultMarkGeocode: false,
    placeholder: '🔍 Cari lokasi di peta...',
    errorMessage: 'Lokasi tidak ditemukan',
    geocoder: L.Control.Geocoder.nominatim({
        geocodingQueryParams: { countrycodes: 'id', limit: 5 }
    })
})
.on('markgeocode', function(e) {
    map.setView(e.geocode.center, 16);
    L.popup()
        .setLatLng(e.geocode.center)
        .setContent('📍 ' + e.geocode.name)
        .openOn(map);
})
.addTo(map);

var warna = { menunggu:'#ff9800', diproses:'#2196f3', selesai:'#4caf50', ditolak:'#f44336' };
var data  = <?= json_encode($peta_data) ?>;

data.forEach(function(l) {
    var icon = L.divIcon({
        html: '<div style="background:' + (warna[l.status]||'#999') + ';width:14px;height:14px;border-radius:50%;border:2px solid white;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>',
        className: '', iconSize: [14,14], iconAnchor: [7,7]
    });
    L.marker([l.latitude, l.longitude], {icon: icon})
        .addTo(map)
        .bindPopup('<strong>#' + l.id + '</strong><br>' + l.nama_pelapor + '<br>' +
                   l.alamat_laporan + '<br><span style="color:' + (warna[l.status]||'#999') + '">' +
                   l.status.toUpperCase() + '</span><br>' +
                   '<a href="detail_laporan.php?id=' + l.id + '">Lihat Detail</a>');
});
</script>
</body>
</html>
