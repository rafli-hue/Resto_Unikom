<?php
require_once 'config.php';
cekLogin(['koki']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Koki - Resto UNIKOM</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="navbar">
    <h1>🍽️ Resto UNIKOM</h1>
    <div class="user-info">
        <span class="badge-role">👨‍🍳 <?= htmlspecialchars($_SESSION['nama']) ?> (Koki)</span>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</div>

<div class="container">
    <h2 class="page-title">Dashboard Koki</h2>

    <div class="tabs">
        <button class="tab-btn active" onclick="switchTab('antrian')">🔥 Antrian Dapur</button>
        <button class="tab-btn" onclick="switchTab('stok')">📦 Stok Bahan</button>
    </div>

    <!-- TAB ANTRIAN -->
    <div id="tab-antrian" class="tab-content active">
        <div id="antrian-container"></div>
    </div>

    <!-- TAB STOK BAHAN (Realtime, read-only) -->
    <div id="tab-stok" class="tab-content">
        <p style="font-size:13px; color:#777; margin-bottom:10px;">
            📡 Sisa stok bahan baku berikut diperbarui otomatis secara realtime. Pengelolaan supplier dan
            pencatatan barang masuk dilakukan oleh Admin Gudang.
        </p>
        <table>
            <thead><tr><th>Bahan</th><th>Tersedia</th><th>Batas Minimum</th><th>Status</th></tr></thead>
            <tbody id="stok-table-body"></tbody>
        </table>
    </div>
</div>

<script src="koki.js"></script>
</body>
</html>