<?php
// Konfigurasi koneksi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pju_system');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:20px;color:red;">
        <h3>Koneksi Database Gagal</h3>
        <p>' . $conn->connect_error . '</p>
        <p>Pastikan XAMPP MySQL sudah berjalan dan database <b>pju_system</b> sudah diimport.</p>
    </div>');
}

$conn->set_charset('utf8mb4');

// Helper: sanitize input
function sanitize($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}

// Helper: redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Helper: cek login admin
function cekLogin() {
    if (!isset($_SESSION['admin_id'])) {
        redirect('../admin/login.php');
    }
}
?>
