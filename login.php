<?php
require_once 'config.php';

if (isset($_SESSION['id_user'])) {
    header("Location: " . $_SESSION['role'] . ".php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];

        header("Location: " . $user['role'] . ".php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}

if (isset($_GET['error']) && $_GET['error'] == 'akses_ditolak') {
    $error = "Anda tidak memiliki akses ke halaman tersebut!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Restoran Pak Resto UNIKOM</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="login-page">

<div class="login-wrapper">
    <div class="login-image-side">
        <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1000&q=80" alt="Suasana Restoran" class="login-image">
        <div class="login-image-overlay">
            <h1>🍽️ Resto UNIKOM</h1>
            <p>Kelola pesanan, dapur, dan stok bahan dalam satu sistem.</p>
        </div>
    </div>

    <div class="login-form-side">
        <div class="login-box">
            <h2 class="login-title">Masuk ke akun</h2>
            <p class="login-subtitle">Silakan masukkan username dan password Anda.</p>

            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Masukkan username" autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Masukkan password">
                </div>

                <button type="submit" class="btn-login">Masuk</button>
            </form>

            <!-- <div class="demo-info">
                <strong>Akun Demo:</strong><br>
                Pelayan: pelayan1 / pelayan123<br>
                Koki: koki1 / koki123<br>
                Kasir: kasir1 / kasir123<br>
                Admin: admin1 / admin123
            </div> -->
        </div>
    </div>
</div>

</body>
</html>