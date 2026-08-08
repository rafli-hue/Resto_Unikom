<?php
require_once 'config.php';
cekLogin(['admin']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin - Resto UNIKOM</title>
<link rel="stylesheet" href="style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="navbar">
    <h1>🍽️ Resto UNIKOM</h1>
    <div class="user-info">
        <span class="badge-role">🗂️ <?= htmlspecialchars($_SESSION['nama']) ?> (Admin)</span>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</div>

<div class="container">
    <h2 class="page-title">Dashboard Admin</h2>

    <div class="tabs">
        <button class="tab-btn active" onclick="switchTab('bahan')">🥘 Bahan Baku</button>
        <button class="tab-btn" onclick="switchTab('menu')">📖 Kelola Menu</button>
        <button class="tab-btn" onclick="switchTab('supplier')">🚚 Supplier</button>
        <button class="tab-btn" onclick="switchTab('masuk')">📥 Barang Masuk</button>
        <button class="tab-btn" onclick="switchTab('laporan')">📊 Laporan Pendapatan</button>
        <button class="tab-btn" onclick="switchTab('keluhan')">📩 Keluhan Terkonfirmasi</button>
    </div>

    <!-- TAB LAPORAN -->
    <div id="tab-laporan" class="tab-content">
        <div class="tabs" style="border-bottom:none;">
            <button class="tab-btn active" data-periode="harian" onclick="gantiPeriode('harian')">Harian</button>
            <button class="tab-btn" data-periode="mingguan" onclick="gantiPeriode('mingguan')">Mingguan</button>
            <button class="tab-btn" data-periode="bulanan" onclick="gantiPeriode('bulanan')">Bulanan</button>
            <button class="tab-btn" data-periode="tahunan" onclick="gantiPeriode('tahunan')">Tahunan</button>
        </div>

        <div class="card-box" style="display:flex; justify-content:space-around; text-align:center;">
            <div>
                <p style="color:#777;">Total Pendapatan</p>
                <h2 style="color:#a8322f;" id="total-pendapatan">Rp 0</h2>
            </div>
            <div>
                <p style="color:#777;">Jumlah Transaksi</p>
                <h2 style="color:#a8322f;" id="total-transaksi">0</h2>
            </div>
        </div>

        <div class="card-box">
            <canvas id="chart-laporan" height="100"></canvas>
        </div>
    </div>

    <!-- TAB KELOLA MENU -->
    <div id="tab-menu" class="tab-content">
        <div class="card-box">
            <h4 id="menu-form-title">Tambah Menu Baru</h4>
            <input type="hidden" id="edit-id-menu">
            <div class="form-group">
                <label>Nama Menu</label>
                <input type="text" id="nama_menu">
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea id="deskripsi"></textarea>
            </div>
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" id="harga">
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select id="id_kategori"></select>
            </div>
            <button class="btn btn-success" onclick="saveMenuAdmin()">💾 Simpan</button>
            <button class="btn btn-secondary" onclick="resetFormMenuAdmin()">Batal</button>
        </div>

        <table>
            <thead><tr><th>Menu</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody id="menu-admin-table-body"></tbody>
        </table>
    </div>

    <!-- TAB BAHAN BAKU -->
    <div id="tab-bahan" class="tab-content active">
        <div class="card-box">
            <h4 id="stok-form-title">Tambah Bahan Baru</h4>
            <input type="hidden" id="edit-id-stok">
            <div class="form-group">
                <label>Nama Bahan</label>
                <input type="text" id="nama_bahan">
            </div>
            <div class="form-group">
                <label>Satuan (kg, liter, pcs, dll)</label>
                <input type="text" id="satuan">
            </div>
            <div class="form-group">
                <label>Jumlah Tersedia</label>
                <input type="number" step="0.01" id="jumlah_tersedia">
            </div>
            <div class="form-group">
                <label>Batas Minimum (peringatan stok menipis)</label>
                <input type="number" step="0.01" id="batas_minimum">
            </div>
            <button class="btn btn-success" onclick="saveStok()">💾 Simpan</button>
            <button class="btn btn-secondary" onclick="resetFormStok()">Batal</button>
        </div>

        <table>
            <thead><tr><th>Bahan</th><th>Tersedia</th><th>Batas Minimum</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody id="stok-table-body"></tbody>
        </table>
    </div>

    <!-- TAB SUPPLIER -->
    <div id="tab-supplier" class="tab-content">
        <div class="card-box">
            <h4 id="supplier-form-title">Tambah Supplier Baru</h4>
            <input type="hidden" id="edit-id-supplier">
            <div class="form-group">
                <label>Nama Supplier</label>
                <input type="text" id="nama_supplier">
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <input type="text" id="kategori_supplier" placeholder="Sayur, Daging, Sembako, dll">
            </div>
            <div class="form-group">
                <label>Telepon</label>
                <input type="text" id="telepon_supplier">
            </div>
            <div class="form-group">
                <label>Alamat</label>
                <input type="text" id="alamat_supplier">
            </div>
            <div class="form-group">
                <label>Nama Kontak</label>
                <input type="text" id="nama_kontak_supplier">
            </div>
            <button class="btn btn-success" onclick="saveSupplier()">💾 Simpan</button>
            <button class="btn btn-secondary" onclick="resetFormSupplier()">Batal</button>
        </div>

        <table>
            <thead><tr><th>Supplier</th><th>Kategori</th><th>Telepon</th><th>Kontak</th><th>Aksi</th></tr></thead>
            <tbody id="supplier-table-body"></tbody>
        </table>
    </div>

    <!-- TAB BARANG MASUK -->
    <div id="tab-masuk" class="tab-content">
        <div class="card-box">
            <h4>Catat Barang Masuk</h4>
            <div class="form-group">
                <label>Supplier</label>
                <select id="bm_id_supplier"></select>
            </div>
            <div class="form-group">
                <label>Catatan (opsional)</label>
                <input type="text" id="bm_catatan">
            </div>
            <div id="bm-items-container"></div>
            <button class="btn btn-secondary" onclick="tambahBarisItemBM()">+ Tambah Bahan</button>
            <br><br>
            <button class="btn btn-success" onclick="saveBarangMasuk()">💾 Simpan Barang Masuk</button>
        </div>

        <table>
            <thead><tr><th>Kode</th><th>Supplier</th><th>Total</th><th>Waktu</th><th>Detail</th></tr></thead>
            <tbody id="barang-masuk-table-body"></tbody>
        </table>
    </div>

    <!-- TAB KELUHAN TERKONFIRMASI -->
    <div id="tab-keluhan" class="tab-content">
        <p style="font-size:13px; color:#777; margin-bottom:10px;">
            Menampilkan keluhan pelanggan yang sudah ditangani/dikonfirmasi oleh Kasir (status "diproses" atau "selesai").
            Keluhan baru yang belum ditangani hanya terlihat di dashboard Kasir.
        </p>
        <table>
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Keluhan</th><th>Status</th><th>Tindak Lanjut</th><th>Dicatat Oleh</th><th>Waktu</th></tr></thead>
            <tbody id="keluhan-admin-table-body"></tbody>
        </table>
    </div>
</div>

<script src="admin.js"></script>
</body>
</html>
