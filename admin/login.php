<?php
session_start();
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}
require_once '../config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $sql    = "SELECT * FROM admin WHERE username = '$username' LIMIT 1";
        $result = $conn->query($sql);
        $admin  = $result->fetch_assoc();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            redirect('dashboard.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Sistem PJU</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="logo">
            <div class="icon">💡</div>
            <h2>Sistem PJU</h2>
            <p>Panel Admin Pelaporan Lampu Jalan</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">🔐 Login</button>
        </form>

        <p style="text-align:center; margin-top:20px; font-size:0.82rem; color:#aaa;">
            Default: admin / admin123
        </p>
        <p style="text-align:center; margin-top:8px; font-size:0.82rem;">
            <a href="../index.php" style="color:#3949ab;">← Kembali ke Halaman Laporan</a>
        </p>
    </div>
</div>
</body>
</html>
