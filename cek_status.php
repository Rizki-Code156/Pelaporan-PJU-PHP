<?php
require_once 'config/db.php';
$telepon = sanitize($conn, $_GET['telepon'] ?? '');
$laporan = [];
if ($telepon) {
    // Ambil juga koordinat & last_update teknisi
    $sql = "SELECT l.*,
                   t.nama AS nama_teknisi,
                   t.telepon AS telepon_teknisi,
                   t.latitude AS tek_lat,
                   t.longitude AS tek_lng,
                   t.last_update AS tek_update
            FROM laporan l
            LEFT JOIN teknisi t ON l.teknisi_id = t.id
            WHERE l.telepon_pelapor = '$telepon'
            ORDER BY l.created_at DESC";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) $laporan[] = $row;
}
$status_label = ['menunggu'=>'Menunggu','diproses'=>'Diproses','selesai'=>'Selesai','ditolak'=>'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Laporan - PJU</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <!-- Leaflet JS di head agar tersedia saat script peta dijalankan -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        .tracking-box {
            background: #e3f2fd;
            border: 1.5px solid #90caf9;
            border-radius: 10px;
            padding: 16px;
            margin-top: 16px;
        }
        .tracking-box h4 {
            color: #1565c0;
            margin-bottom: 10px;
            font-size: 1rem;
        }
        .tracking-map {
            height: 280px;
            border-radius: 8px;
            border: 1.5px solid #90caf9;
            margin-top: 10px;
        }
        .pulse {
            display: inline-block;
            width: 10px; height: 10px;
            border-radius: 50%;
            background: #4caf50;
            box-shadow: 0 0 0 0 rgba(76,175,80,0.6);
            animation: pulse 1.5s infinite;
            margin-right: 6px;
            vertical-align: middle;
        }
        @keyframes pulse {
            0%   { box-shadow: 0 0 0 0 rgba(76,175,80,0.6); }
            70%  { box-shadow: 0 0 0 8px rgba(76,175,80,0); }
            100% { box-shadow: 0 0 0 0 rgba(76,175,80,0); }
        }
        .no-location {
            background: #fff8e1;
            border: 1.5px solid #ffe082;
            border-radius: 8px;
            padding: 12px 16px;
            color: #e65100;
            font-size: 0.88rem;
            margin-top: 10px;
        }
    </style>
</head>
<body>
<div class="navbar">
    <div class="brand"><span>💡</span> Sistem PJU</div>
    <nav>
        <a href="index.php" style="color:rgba(255,255,255,0.85);">🏠 Beranda</a>
        <a href="cek_status.php" style="color:white;">🔍 Cek Status</a>
        <a href="admin/login.php"
           style="background:#fdd835; color:#1a237e; padding:7px 16px; border-radius:8px; font-weight:700; margin-left:8px;">
            🔐 Login Admin
        </a>
    </nav>
</div>

<div class="container">
    <div class="card" style="margin-top:24px;">
        <h2>🔍 Status Laporan Anda</h2>
        <p style="color:#666; margin-bottom:14px; font-size:0.9rem;">
            Masukkan nomor telepon yang digunakan saat melapor
        </p>
        <form method="GET">
            <div class="form-row">
                <div class="form-group">
                    <input type="tel" name="telepon" value="<?= htmlspecialchars($telepon) ?>"
                           placeholder="Contoh: 081234567890" required>
                </div>
                <div><button type="submit" class="btn btn-primary">Cari</button></div>
            </div>
        </form>
    </div>

    <?php if ($telepon && empty($laporan)): ?>
        <div class="alert alert-info">
            Tidak ada laporan ditemukan untuk nomor <strong><?= htmlspecialchars($telepon) ?></strong>
        </div>
    <?php endif; ?>

    <?php foreach ($laporan as $idx => $l): ?>
    <div class="card">
        <!-- Header -->
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px;">
            <div>
                <strong style="font-size:1.1rem;">Laporan #<?= $l['id'] ?></strong>
                <span class="badge badge-<?= $l['status'] ?>" style="margin-left:10px;">
                    <?= $status_label[$l['status']] ?>
                </span>
            </div>
            <small style="color:#888;"><?= date('d M Y H:i', strtotime($l['created_at'])) ?></small>
        </div>
        <hr style="margin:14px 0; border:none; border-top:1px solid #eee;">

        <!-- Info Laporan -->
        <p><strong>📍 Alamat:</strong> <?= htmlspecialchars($l['alamat_laporan']) ?></p>
        <?php if ($l['deskripsi']): ?>
        <p style="margin-top:8px;"><strong>📝 Deskripsi:</strong> <?= htmlspecialchars($l['deskripsi']) ?></p>
        <?php endif; ?>
        <?php if ($l['nama_teknisi']): ?>
        <p style="margin-top:8px;">
            <strong>👷 Teknisi:</strong> <?= htmlspecialchars($l['nama_teknisi']) ?>
            <?php if ($l['telepon_teknisi']): ?>
            — <a href="tel:<?= htmlspecialchars($l['telepon_teknisi']) ?>"
                 style="color:#1565c0;">📱 <?= htmlspecialchars($l['telepon_teknisi']) ?></a>
            <?php endif; ?>
        </p>
        <?php endif; ?>
        <?php if ($l['catatan_admin']): ?>
        <div class="alert alert-info" style="margin-top:12px;">
            <strong>💬 Catatan Admin:</strong> <?= htmlspecialchars($l['catatan_admin']) ?>
        </div>
        <?php endif; ?>
        <?php if ($l['foto']): ?>
        <div style="margin-top:12px;">
            <strong>📷 Foto:</strong><br>
            <img src="uploads/<?= htmlspecialchars($l['foto']) ?>"
                 style="max-width:280px; border-radius:8px; margin-top:8px; border:1px solid #ddd; cursor:pointer;"
                 onclick="window.open(this.src)">
        </div>
        <?php endif; ?>

        <!-- Timeline Status -->
        <div style="margin-top:20px; display:flex; align-items:center;">
            <?php
            $steps = ['menunggu','diproses','selesai'];
            $cur   = array_search($l['status'], $steps);
            foreach ($steps as $i => $s):
                $done = ($cur !== false && $i <= $cur && $l['status'] !== 'ditolak');
            ?>
            <div style="flex:1; text-align:center;">
                <div style="width:30px; height:30px; border-radius:50%; margin:0 auto;
                     background:<?= $done ? '#2e7d32' : '#e0e0e0' ?>;
                     color:<?= $done ? 'white' : '#999' ?>;
                     display:flex; align-items:center; justify-content:center;
                     font-size:0.85rem; font-weight:700; box-shadow: 0 1px 4px rgba(0,0,0,0.1);">
                    <?= $done ? '✓' : ($i+1) ?>
                </div>
                <div style="font-size:0.75rem; margin-top:5px; font-weight:600;
                     color:<?= $done ? '#2e7d32' : '#bbb' ?>;">
                    <?= ucfirst($s) ?>
                </div>
            </div>
            <?php if ($i < count($steps)-1): ?>
            <div style="flex:2; height:3px; border-radius:2px;
                 background:<?= ($cur !== false && $i < $cur && $l['status'] !== 'ditolak') ? '#2e7d32' : '#e0e0e0' ?>;"></div>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($l['status'] === 'ditolak'): ?>
        <div class="alert alert-danger" style="margin-top:14px;">
            ❌ Laporan ini ditolak. Silakan hubungi admin untuk informasi lebih lanjut.
        </div>
        <?php endif; ?>

        <!-- ===== TRACKING TEKNISI (hanya saat status diproses) ===== -->
        <?php if ($l['status'] === 'diproses' && $l['teknisi_id']): ?>
        <div class="tracking-box">
            <h4>🗺️ Lokasi Teknisi Saat Ini</h4>

            <?php if ($l['tek_lat'] && $l['tek_lng']): ?>
                <p style="font-size:0.88rem; color:#555;">
                    <span class="pulse"></span>
                    <strong><?= htmlspecialchars($l['nama_teknisi']) ?></strong>
                    sedang dalam perjalanan ke lokasi Anda
                    <?php if ($l['tek_update']): ?>
                    — <span style="color:#888;">diperbarui <?= date('d M H:i', strtotime($l['tek_update'])) ?></span>
                    <?php endif; ?>
                </p>
                <!-- Peta tracking -->
                <div class="tracking-map" id="map-<?= $idx ?>"></div>
                <small style="color:#888; font-size:0.78rem; margin-top:6px; display:block;">
                    🔵 Posisi teknisi &nbsp;|&nbsp; 🔴 Lokasi laporan Anda
                </small>

                <script>
                (function() {
                    // Jalankan setelah DOM siap
                    function initMap() {
                        var latLaporan = <?= $l['latitude'] ?>;
                        var lngLaporan = <?= $l['longitude'] ?>;
                        var latTeknisi = <?= $l['tek_lat'] ?>;
                        var lngTeknisi = <?= $l['tek_lng'] ?>;

                        var mapEl = document.getElementById('map-<?= $idx ?>');
                        if (!mapEl) return;

                        var map = L.map('map-<?= $idx ?>').setView(
                            [(latLaporan + latTeknisi) / 2, (lngLaporan + lngTeknisi) / 2], 14
                        );
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '© OpenStreetMap'
                        }).addTo(map);

                        // Icon teknisi (biru)
                        var iconTeknisi = L.divIcon({
                            html: '<div style="background:#1565c0;color:white;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.1rem;border:3px solid white;box-shadow:0 2px 8px rgba(0,0,0,0.3);">👷</div>',
                            className: '', iconSize: [36,36], iconAnchor: [18,18]
                        });

                        // Icon laporan (merah)
                        var iconLaporan = L.divIcon({
                            html: '<div style="background:#c62828;color:white;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.1rem;border:3px solid white;box-shadow:0 2px 8px rgba(0,0,0,0.3);">💡</div>',
                            className: '', iconSize: [36,36], iconAnchor: [18,18]
                        });

                        L.marker([latTeknisi, lngTeknisi], {icon: iconTeknisi})
                            .addTo(map)
                            .bindPopup('<strong>👷 <?= htmlspecialchars(addslashes($l['nama_teknisi'])) ?></strong><br>Teknisi sedang bertugas')
                            .openPopup();

                        L.marker([latLaporan, lngLaporan], {icon: iconLaporan})
                            .addTo(map)
                            .bindPopup('<strong>💡 Lokasi Laporan #<?= $l['id'] ?></strong><br><?= htmlspecialchars(addslashes(substr($l['alamat_laporan'],0,60))) ?>');

                        L.polyline(
                            [[latTeknisi, lngTeknisi], [latLaporan, lngLaporan]],
                            { color: '#1565c0', weight: 3, dashArray: '8,6', opacity: 0.7 }
                        ).addTo(map);

                        map.fitBounds([
                            [latLaporan, lngLaporan],
                            [latTeknisi, lngTeknisi]
                        ], { padding: [40, 40] });
                    }

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', initMap);
                    } else {
                        initMap();
                    }
                })();
                </script>

            <?php else: ?>
                <div class="no-location">
                    ⏳ <strong><?= htmlspecialchars($l['nama_teknisi']) ?></strong>
                    sudah ditugaskan namun posisi belum tersedia.
                    Silakan hubungi teknisi di
                    <?php if ($l['telepon_teknisi']): ?>
                        <a href="tel:<?= htmlspecialchars($l['telepon_teknisi']) ?>"
                           style="color:#e65100; font-weight:700;">
                            📱 <?= htmlspecialchars($l['telepon_teknisi']) ?>
                        </a>
                    <?php else: ?>
                        nomor yang tertera.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>
    <?php endforeach; ?>

    <p style="text-align:center; color:#aaa; font-size:0.82rem; margin-bottom:30px;">
        Sistem Pelaporan PJU &copy; <?= date('Y') ?>
    </p>
</div>

</body>
</html>
