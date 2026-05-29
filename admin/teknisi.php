<?php
session_start();
require_once '../config/db.php';
cekLogin();

$sukses = $error = '';

// Tambah teknisi
if (isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
    $nama    = sanitize($conn, $_POST['nama'] ?? '');
    $telepon = sanitize($conn, $_POST['telepon'] ?? '');
    $email   = sanitize($conn, $_POST['email'] ?? '');
    if (empty($nama)) {
        $error = 'Nama teknisi wajib diisi.';
    } else {
        $conn->query("INSERT INTO teknisi (nama, telepon, email) VALUES ('$nama','$telepon','$email')");
        $sukses = 'Teknisi berhasil ditambahkan.';
    }
}

// Edit teknisi
if (isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id      = intval($_POST['id']);
    $nama    = sanitize($conn, $_POST['nama'] ?? '');
    $telepon = sanitize($conn, $_POST['telepon'] ?? '');
    $email   = sanitize($conn, $_POST['email'] ?? '');
    $status  = sanitize($conn, $_POST['status'] ?? 'aktif');
    if ($id && $nama) {
        $conn->query("UPDATE teknisi SET nama='$nama', telepon='$telepon', email='$email', status='$status' WHERE id=$id");
        $sukses = 'Data teknisi berhasil diperbarui.';
    }
}

// Hapus teknisi
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $conn->query("UPDATE laporan SET teknisi_id=NULL WHERE teknisi_id=$id");
    $conn->query("DELETE FROM teknisi WHERE id=$id");
    $sukses = 'Teknisi berhasil dihapus.';
}

$teknisi_list = $conn->query("SELECT t.*, COUNT(l.id) AS jml_laporan
    FROM teknisi t LEFT JOIN laporan l ON t.id = l.teknisi_id
    GROUP BY t.id ORDER BY t.nama");

// Edit mode
$edit_data = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $edit_data = $conn->query("SELECT * FROM teknisi WHERE id=$eid")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Teknisi - Admin PJU</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="admin-layout">
    <div class="sidebar">
        <div class="sidebar-brand"><span>💡</span> Admin PJU</div>
        <nav>
            <a href="dashboard.php"><span>📊</span> Dashboard</a>
            <a href="laporan.php"><span>📋</span> Laporan</a>
            <a href="teknisi.php" class="active"><span>👷</span> Teknisi</a>
            <a href="tracking.php"><span>🗺️</span> Tracking Teknisi</a>
            <a href="logout.php"><span>🚪</span> Logout</a>
        </nav>
    </div>

    <div class="admin-content">
        <div class="admin-header">
            <h1>👷 Manajemen Teknisi</h1>
        </div>

        <?php if ($sukses): ?><div class="alert alert-success">✅ <?= $sukses ?></div><?php endif; ?>
        <?php if ($error):  ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

        <div style="display:grid; grid-template-columns:1fr 2fr; gap:20px;">

            <!-- Form Tambah/Edit -->
            <div class="card" style="margin-bottom:0;">
                <h2><?= $edit_data ? '✏️ Edit Teknisi' : '➕ Tambah Teknisi' ?></h2>
                <form method="POST">
                    <input type="hidden" name="aksi" value="<?= $edit_data ? 'edit' : 'tambah' ?>">
                    <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Nama Teknisi *</label>
                        <input type="text" name="nama" required
                               value="<?= htmlspecialchars($edit_data['nama'] ?? '') ?>"
                               placeholder="Nama lengkap teknisi">
                    </div>
                    <div class="form-group">
                        <label>Nomor Telepon</label>
                        <input type="tel" name="telepon"
                               value="<?= htmlspecialchars($edit_data['telepon'] ?? '') ?>"
                               placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email"
                               value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>"
                               placeholder="email@contoh.com">
                    </div>
                    <?php if ($edit_data): ?>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="aktif" <?= $edit_data['status']==='aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $edit_data['status']==='nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary btn-block">
                        <?= $edit_data ? '💾 Simpan Perubahan' : '➕ Tambah Teknisi' ?>
                    </button>
                    <?php if ($edit_data): ?>
                    <a href="teknisi.php" class="btn btn-secondary btn-block" style="margin-top:8px; text-align:center;">Batal</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Daftar Teknisi -->
            <div class="card" style="margin-bottom:0;">
                <h2>📋 Daftar Teknisi</h2>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama</th>
                                <th>Telepon</th>
                                <th>Email</th>
                                <th>Laporan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($t = $teknisi_list->fetch_assoc()): ?>
                            <tr>
                                <td><?= $t['id'] ?></td>
                                <td><?= htmlspecialchars($t['nama']) ?></td>
                                <td><?= htmlspecialchars($t['telepon'] ?: '-') ?></td>
                                <td><?= htmlspecialchars($t['email'] ?: '-') ?></td>
                                <td><?= $t['jml_laporan'] ?></td>
                                <td><span class="badge badge-<?= $t['status'] ?>"><?= ucfirst($t['status']) ?></span></td>
                                <td>
                                    <a href="teknisi.php?edit=<?= $t['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="teknisi.php?hapus=<?= $t['id'] ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Hapus teknisi <?= htmlspecialchars(addslashes($t['nama'])) ?>?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
