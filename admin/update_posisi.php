<?php
session_start();
require_once '../config/db.php';
cekLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teknisi_id = intval($_POST['teknisi_id'] ?? 0);
    $lat        = floatval($_POST['latitude'] ?? 0);
    $lng        = floatval($_POST['longitude'] ?? 0);

    if ($teknisi_id && $lat && $lng) {
        $conn->query("UPDATE teknisi SET latitude=$lat, longitude=$lng, last_update=NOW() WHERE id=$teknisi_id");
    }
}
redirect('tracking.php');
?>
