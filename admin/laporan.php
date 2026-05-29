<?php
session_start();
require_once '../config/db.php';
cekLogin();

// Filter
$filter_status = sanitize($conn, $_GET['status'] ?? '');
$filter_cari   = sanitize($conn, $_GET['cari'] ?? '');

$where = "WHERE 1=1";
if ($filter_status) $where .= " AND l.status = '$filter_status'";
if ($filter_cari)   $where .= " AND (l.nama_pelapor LIKE '%$filter_cari%' OR l.alamat_laporan LIKE '%$filter_cari%')";

$laporan = $conn->query("SELECT l.*, t.nama AS nama_teknisi FROM laporan l
    LEFT JOIN teknisi t ON l.teknisi_id = t.id
    $where ORDER BY l.created_at DESC");

$status_label = ['menunggu'=>'Menunggu','diproses'=>'Diproses','selesai'=>'Selesai','ditolak'=>'Ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Laporan - Admin PJU</title>
    <link rel="stylesheet" href="../assets/style.css">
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
            <h1>📋 Daftar Laporan</h1>
        </div>

        <!-- Filter -->
        <div class="card">
            <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
                <div class="form-group" style="margin:0; flex:1; min-width:180px;">
                    <label>Cari</label>
                    <input type="text" name="cari" value="<?= htmlspecialchars($filter_cari) ?>"
                           placeholder="Nama pelapor / alamat...">
                </div>
                <div class="form-group" style="margin:0; min-width:150px;">
                    <label>Status</label>
                    <select name="status">
                        <option value="">Semua Status</option>
                        <?php foreach ($status_label as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $filter_status === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">🔍 Filter</button>
                    <a href="laporan.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
                </div>
            </form>
        </div>

        <!-- Tabel -->
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Pelapor</th>
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th>Teknisi</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    while ($l = $laporan->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= $l['id'] ?></td>
                            <td><?= htmlspecialchars($l['nama_pelapor']) ?></td>
                            <td><?= htmlspecialchars($l['telepon_pelapor'] ?: '-') ?></td>
                            <td style="max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"
                                title="<?= htmlspecialchars($l['alamat_laporan']) ?>">
                                <?= htmlspecialchars($l['alamat_laporan']) ?>
                            </td>
                            <td><?= $l['nama_teknisi'] ? htmlspecialchars($l['nama_teknisi']) : '<span style="color:#aaa">-</span>' ?></td>
                            <td><span class="badge badge-<?= $l['status'] ?>"><?= $status_label[$l['status']] ?></span></td>
                            <td><?= date('d/m/Y H:i', strtotime($l['created_at'])) ?></td>
                            <td>
                                <a href="detail_laporan.php?id=<?= $l['id'] ?>" class="btn btn-primary btn-sm">Detail</a>
                                <a href="hapus_laporan.php?id=<?= $l['id'] ?>"
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Hapus laporan #<?= $l['id'] ?>?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
