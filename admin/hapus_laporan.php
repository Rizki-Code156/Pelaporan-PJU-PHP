<?php
session_start();
require_once '../config/db.php';
cekLogin();

$id = intval($_GET['id'] ?? 0);
if ($id) {
    // Hapus foto jika ada
    $result = $conn->query("SELECT foto FROM laporan WHERE id=$id");
    $row    = $result->fetch_assoc();
    if ($row && $row['foto']) {
        $path = __DIR__ . '/../uploads/' . $row['foto'];
        if (file_exists($path)) unlink($path);
    }
    $conn->query("DELETE FROM laporan WHERE id=$id");
}
redirect('laporan.php');
?>
