<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// Ambil dan validasi input
$nama      = sanitize($conn, $_POST['nama_pelapor'] ?? '');
$telepon   = sanitize($conn, $_POST['telepon_pelapor'] ?? '');
$alamat    = sanitize($conn, $_POST['alamat_laporan'] ?? '');
$lat       = floatval($_POST['latitude'] ?? 0);
$lng       = floatval($_POST['longitude'] ?? 0);
$deskripsi = sanitize($conn, $_POST['deskripsi'] ?? '');

// Validasi wajib
if (empty($nama) || empty($alamat) || $lat == 0 || $lng == 0) {
    $_SESSION['error'] = 'Nama, alamat, dan lokasi wajib diisi.';
    redirect('index.php');
}

// Validasi koordinat
if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    $_SESSION['error'] = 'Koordinat lokasi tidak valid.';
    redirect('index.php');
}

// Upload foto
$foto_nama = null;
if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $_FILES['foto']['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed)) {
        $_SESSION['error'] = 'Format foto tidak valid. Gunakan JPG atau PNG.';
        redirect('index.php');
    }
    if ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
        $_SESSION['error'] = 'Ukuran foto maksimal 5MB.';
        redirect('index.php');
    }

    $ext       = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
    $foto_nama = 'foto_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
    $upload_dir = __DIR__ . '/uploads/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    if (!move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $foto_nama)) {
        $_SESSION['error'] = 'Gagal mengupload foto. Coba lagi.';
        redirect('index.php');
    }
}

// Simpan ke database
$foto_val = $foto_nama ? "'$foto_nama'" : "NULL";
$sql = "INSERT INTO laporan (nama_pelapor, telepon_pelapor, alamat_laporan, latitude, longitude, deskripsi, foto)
        VALUES ('$nama', '$telepon', '$alamat', $lat, $lng, '$deskripsi', $foto_val)";

if ($conn->query($sql)) {
    $id = $conn->insert_id;
    $_SESSION['sukses'] = "Laporan berhasil dikirim! Nomor laporan Anda: <strong>#$id</strong>. Tim teknisi akan segera menangani.";
} else {
    $_SESSION['error'] = 'Gagal menyimpan laporan. Silakan coba lagi.';
}

redirect('index.php');
?>
