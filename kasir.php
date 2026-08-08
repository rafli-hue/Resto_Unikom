<?php
require_once 'config.php';
cekLogin(['kasir']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Kasir - Resto UNIKOM</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="navbar">
    <h1>🍽️ Resto UNIKOM</h1>
    <div class="user-info">
        <span class="badge-role">💰 <?= htmlspecialchars($_SESSION['nama']) ?> (Kasir)</span>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</div>

<div class="container">
    <h2 class="page-title">Dashboard Kasir</h2>

    <div class="tabs">
        <button class="tab-btn active" onclick="switchTab('bayar')">💳 Pembayaran</button>
        <button class="tab-btn" onclick="switchTab('keluhan')">📩 Keluhan Pelanggan</button>
    </div>

    <!-- TAB PEMBAYARAN -->
    <div id="tab-bayar" class="tab-content active">
        <div id="bayar-container"></div>
    </div>

    <!-- TAB KELUHAN -->
    <div id="tab-keluhan" class="tab-content">
        <div class="card-box">
            <h4>Catat Keluhan Baru</h4>
            <div class="form-group">
                <label>Nama Pelanggan</label>
                <input type="text" id="keluhan_nama">
            </div>
            <div class="form-group">
                <label>Isi Keluhan</label>
                <textarea id="keluhan_isi"></textarea>
            </div>
            <button class="btn btn-success" onclick="saveKeluhan()">💾 Simpan Keluhan</button>
        </div>

        <table>
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Keluhan</th><th>Status</th><th>Tindak Lanjut</th><th>Aksi</th></tr></thead>
            <tbody id="keluhan-table-body"></tbody>
        </table>
    </div>
</div>

<!-- Modal Detail & Bayar -->
<div id="overlay" class="overlay" onclick="closeModal(); closeKeluhanModal();"></div>

<div id="bayar-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <div id="nota-content"></div>
    </div>
</div>

<div id="keluhan-modal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeKeluhanModal()">&times;</span>
        <h3>Tangani Keluhan</h3>
        <input type="hidden" id="proses-id-keluhan">
        <div class="form-group">
            <label>Status</label>
            <select id="proses-status-keluhan">
                <option value="diproses">Diproses</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>
        <div class="form-group">
            <label>Tindak Lanjut</label>
            <textarea id="proses-tindak-lanjut"></textarea>
        </div>
        <button class="btn btn-success" onclick="prosesKeluhan()">💾 Simpan</button>
    </div>
</div>

<script src="kasir.js"></script>
</body>
</html>