<?php
session_start();
require_once '../config/db.php';
cekLogin();

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('laporan.php');

// Proses update status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status      = sanitize($conn, $_POST['status'] ?? '');
    $teknisi_id  = intval($_POST['teknisi_id'] ?? 0);
    $catatan     = sanitize($conn, $_POST['catatan_admin'] ?? '');

    $valid_status = ['menunggu','diproses','selesai','ditolak'];
    if (!in_array($status, $valid_status)) {
        $error = 'Status tidak valid.';
    } else {
        $tek_val = $teknisi_id > 0 ? $teknisi_id : 'NULL';
        $sql = "UPDATE laporan SET status='$status', teknisi_id=$tek_val,
                catatan_admin='$catatan' WHERE id=$id";
        if ($conn->query($sql)) {
            $sukses = 'Laporan berhasil diperbarui.';
        } else {
            $error = 'Gagal memperbarui laporan.';
        }
    }
}

// Ambil data laporan
$result = $conn->query("SELECT l.*, t.nama AS nama_teknisi FROM laporan l
    LEFT JOIN teknisi t ON l.teknisi_id = t.id WHERE l.id = $id");
$l = $result->fetch_assoc();
if (!$l) redirect('laporan.php');

// Daftar teknisi aktif
$teknisi_list = $conn->query("SELECT * FROM teknisi WHERE status='aktif' ORDER BY nama");

$status_label = ['menunggu'=>'Menunggu','diproses'=>'Diproses','selesai'=>'Selesai','ditolak'=>'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan #<?= $id ?> - Admin PJU</title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css"/>
</head>
<body>
<div class="admin-layout">
    <div class="sidebar">
        <div class="sidebar-brand"><span>💡</span> Admin PJU</div>
        <nav>
            <a href="dashboard.php"><span>📊</span> Dashboard</a>
            <a href="laporan.php" class="active"><span>📋</span> Laporan</a>
            <a href="teknisi.php"><span>👷</span> Teknisi</a>
            <a href="tracking.php"><span>🗺️</span> Tracking Teknisi</a>
            <a href="logout.php"><span>🚪</span> Logout</a>
        </nav>
    </div>

    <div class="admin-content">
        <div class="admin-header">
            <h1>📋 Detail Laporan #<?= $id ?></h1>
            <a href="laporan.php" class="btn btn-secondary btn-sm">← Kembali</a>
        </div>

        <?php if (isset($sukses)): ?>
            <div class="alert alert-success">✅ <?= $sukses ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">❌ <?= $error ?></div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">

            <!-- Info Laporan -->
            <div class="card" style="margin-bottom:0;">
                <h2>📄 Informasi Laporan</h2>
                <table style="font-size:0.9rem;">
                    <tr>
                        <td style="padding:8px 0; color:#888; width:130px;">Nomor Laporan</td>
                        <td><strong>#<?= $l['id'] ?></strong></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Nama Pelapor</td>
                        <td><?= htmlspecialchars($l['nama_pelapor']) ?></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Telepon</td>
                        <td><?= htmlspecialchars($l['telepon_pelapor'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Alamat</td>
                        <td><?= htmlspecialchars($l['alamat_laporan']) ?></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Koordinat</td>
                        <td><?= $l['latitude'] ?>, <?= $l['longitude'] ?></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Deskripsi</td>
                        <td><?= htmlspecialchars($l['deskripsi'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Status</td>
                        <td><span class="badge badge-<?= $l['status'] ?>"><?= $status_label[$l['status']] ?></span></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Teknisi</td>
                        <td><?= $l['nama_teknisi'] ? htmlspecialchars($l['nama_teknisi']) : '-' ?></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Tanggal Lapor</td>
                        <td><?= date('d M Y H:i', strtotime($l['created_at'])) ?></td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; color:#888;">Terakhir Update</td>
                        <td><?= date('d M Y H:i', strtotime($l['updated_at'])) ?></td>
                    </tr>
                </table>

                <?php if ($l['foto']): ?>
                <div style="margin-top:16px;">
                    <strong>📷 Foto Laporan:</strong><br>
                    <img src="../uploads/<?= htmlspecialchars($l['foto']) ?>"
                         style="max-width:100%; border-radius:8px; margin-top:8px; border:1px solid #ddd; cursor:pointer;"
                         onclick="window.open(this.src)">
                </div>
                <?php else: ?>
                <div class="alert alert-info" style="margin-top:16px;">Tidak ada foto dilampirkan</div>
                <?php endif; ?>
            </div>

            <!-- Update Status -->
            <div>
                <div class="card" style="margin-bottom:20px;">
                    <h2>⚙️ Update Status Laporan</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" required>
                                <?php foreach ($status_label as $k => $v): ?>
                                <option value="<?= $k ?>" <?= $l['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tugaskan Teknisi</label>
                            <select name="teknisi_id">
                                <option value="0">-- Pilih Teknisi --</option>
                                <?php while ($t = $teknisi_list->fetch_assoc()): ?>
                                <option value="<?= $t['id'] ?>" <?= $l['teknisi_id'] == $t['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['nama']) ?> (<?= $t['telepon'] ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Catatan Admin</label>
                            <textarea name="catatan_admin" placeholder="Catatan penanganan..."><?= htmlspecialchars($l['catatan_admin'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-success btn-block">💾 Simpan Perubahan</button>
                    </form>
                </div>

                <!-- Peta Lokasi -->
                <div class="card" style="margin-bottom:0;">
                    <h2>📍 Lokasi di Peta</h2>
                    <div id="map" style="height:280px; border-radius:8px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
<script>
var lat = <?= $l['latitude'] ?>;
var lng = <?= $l['longitude'] ?>;
var map = L.map('map').setView([lat, lng], 16);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(map);

// Search box
L.Control.geocoder({
    defaultMarkGeocode: false,
    placeholder: '🔍 Cari lokasi...',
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

L.marker([lat, lng]).addTo(map)
    .bindPopup('<strong><?= htmlspecialchars(addslashes($l['alamat_laporan'])) ?></strong>')
    .openPopup();
</script>
</body>
</html>
