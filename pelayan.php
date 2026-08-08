<?php
require_once 'config.php';
cekLogin(['pelayan']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Pelayan - Resto UNIKOM</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="navbar">
    <h1>🍽️ Resto UNIKOM</h1>
    <div class="user-info">
        <span class="badge-role">👤 <?= htmlspecialchars($_SESSION['nama']) ?> (Pelayan)</span>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</div>

<div class="container">
    <h2 class="page-title">Dashboard Pelayan</h2>

    <div class="tabs">
        <button class="tab-btn active" onclick="switchTab('meja')">🪑 Status Meja</button>
        <button class="tab-btn" onclick="switchTab('pesanan')">📋 Pesanan Aktif</button>
        <button class="tab-btn" onclick="switchTab('menu')">📖 Menu</button>
    </div>

    <!-- TAB MEJA -->
    <div id="tab-meja" class="tab-content active">
        <div id="meja-container" class="meja-grid">
            <p>Memuat data meja...</p>
        </div>
    </div>

    <!-- TAB PESANAN AKTIF -->
    <div id="tab-pesanan" class="tab-content">
        <div id="pesanan-container"></div>
    </div>

    <!-- TAB MENU (Lihat saja) -->
    <div id="tab-menu" class="tab-content">
        <div id="menu-view-kategori-filter" class="kategori-filter"></div>
        <div id="menu-view-list" class="menu-view-grid"></div>
    </div>
</div>

<!-- Overlay & Modal Buat Pesanan -->
<div id="overlay" class="overlay" onclick="closeModal()"></div>

<div id="order-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3>Buat Pesanan Baru - <span id="modal-meja-nama"></span></h3>
        <input type="hidden" id="modal-id-meja">

        <div class="form-group">
            <label>Jumlah Pelanggan</label>
            <input type="number" id="jumlah_pelanggan" min="1" value="1">
        </div>

        <h4 style="margin-top:15px; margin-bottom:5px;">Pilih Menu:</h4>
        <div id="kategori-filter" class="kategori-filter"></div>
        <div id="menu-pick-list" class="menu-pick-list"></div>

        <div style="text-align:right; margin:15px 0; font-size:18px; font-weight:bold; color:#a8322f;">
            Total: Rp <span id="order-total">0</span>
        </div>

        <button class="btn btn-primary" style="width:100%; padding:12px;" onclick="submitPesanan()">Simpan Pesanan</button>
    </div>
</div>

<script src="pelayan.js"></script>
</body>
</html>