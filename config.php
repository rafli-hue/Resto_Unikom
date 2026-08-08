<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "restoran_unikom";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Fungsi cek login & role
function cekLogin($role_diizinkan = []) {
    if (!isset($_SESSION['id_user'])) {
        header("Location: login.php");
        exit;
    }
    if (!empty($role_diizinkan) && !in_array($_SESSION['role'], $role_diizinkan)) {
        header("Location: login.php?error=akses_ditolak");
        exit;
    }
}
?>