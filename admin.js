let dataStok = [];
let dataSupplier = [];
let dataBarangMasuk = [];
let dataKeluhanAdmin = [];
let dataMenuAdmin = [];
let dataKategoriAdmin = [];
let currentChart = null;

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');

    if (tab === 'bahan') loadStok();
    if (tab === 'menu') loadMenuKelolaAdmin();
    if (tab === 'supplier') loadSupplier();
    if (tab === 'masuk') { loadStok(); loadSupplier(); loadBarangMasuk(); }
    if (tab === 'laporan') loadLaporan('harian');
    if (tab === 'keluhan') loadKeluhanAdmin();
}

// ===========================================
// ===== LAPORAN PENDAPATAN =====
// ===========================================
function gantiPeriode(periode) {
    document.querySelectorAll('#tab-laporan .tab-btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
    loadLaporan(periode);
}

async function loadLaporan(periode) {
    const res = await fetch('api.php?action=get_laporan&periode=' + periode);
    const data = await res.json();

    document.getElementById('total-pendapatan').innerText = 'Rp ' + (data.summary.total || 0).toLocaleString('id-ID');
    document.getElementById('total-transaksi').innerText = data.summary.jumlah || 0;

    renderChart(data.chart);
}

function renderChart(data) {
    const ctx = document.getElementById('chart-laporan').getContext('2d');

    if (currentChart) currentChart.destroy();

    currentChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(d => d.periode),
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: data.map(d => d.total),
                backgroundColor: '#a8322f'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });
}

// ===========================================
// ===== KELOLA MENU (Admin) =====
// ===========================================
async function loadMenuKelolaAdmin() {
    const resMenu = await fetch('api.php?action=get_menu');
    dataMenuAdmin = await resMenu.json();

    const resKategori = await fetch('api.php?action=get_kategori');
    dataKategoriAdmin = await resKategori.json();

    renderKategoriOptionsAdmin();
    renderTabelMenuAdmin();
}

function renderKategoriOptionsAdmin() {
    const select = document.getElementById('id_kategori');
    if (!select) return;
    select.innerHTML = '';
    dataKategoriAdmin.forEach(k => {
        const opt = document.createElement('option');
        opt.value = k.id_kategori;
        opt.innerText = k.nama_kategori;
        select.appendChild(opt);
    });
}

function renderTabelMenuAdmin() {
    const tbody = document.getElementById('menu-admin-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';

    dataMenuAdmin.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.nama_menu}</td>
            <td>${item.nama_kategori}</td>
            <td>Rp ${parseInt(item.harga).toLocaleString('id-ID')}</td>
            <td><span class="badge badge-${item.status}">${item.status}</span></td>
            <td>
                <button class="btn btn-warning" onclick="editMenuAdmin(${item.id_menu})">Edit</button>
                <button class="btn ${item.status === 'tersedia' ? 'btn-danger' : 'btn-success'}"
                    onclick="toggleStokMenuAdmin(${item.id_menu}, '${item.status === 'tersedia' ? 'habis' : 'tersedia'}')">
                    ${item.status === 'tersedia' ? 'Tandai Habis' : 'Tersedia Lagi'}
                </button>
                <button class="btn btn-danger" onclick="hapusMenuAdmin(${item.id_menu})">Hapus</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function editMenuAdmin(id) {
    const item = dataMenuAdmin.find(m => m.id_menu == id);
    document.getElementById('menu-form-title').innerText = 'Edit Menu';
    document.getElementById('edit-id-menu').value = item.id_menu;
    document.getElementById('nama_menu').value = item.nama_menu;
    document.getElementById('deskripsi').value = item.deskripsi;
    document.getElementById('harga').value = item.harga;
    document.getElementById('id_kategori').value = item.id_kategori;
    window.scrollTo(0, 0);
}

async function saveMenuAdmin() {
    const id = document.getElementById('edit-id-menu').value;
    const data = {
        nama_menu: document.getElementById('nama_menu').value.trim(),
        deskripsi: document.getElementById('deskripsi').value.trim(),
        harga: document.getElementById('harga').value,
        id_kategori: document.getElementById('id_kategori').value
    };

    if (!data.nama_menu || !data.harga) {
        alert('Nama dan harga wajib diisi!');
        return;
    }

    if (!data.id_kategori) {
        alert('Kategori wajib dipilih! Jika daftar kategori kosong, tambahkan kategori dulu di database.');
        return;
    }

    let url = 'api.php?action=tambah_menu';
    if (id) {
        data.id_menu = id;
        url = 'api.php?action=update_menu';
    }

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();

        if (result.success) {
            alert('Berhasil disimpan!');
            resetFormMenuAdmin();
            loadMenuKelolaAdmin();
        } else {
            alert('Gagal menyimpan: ' + (result.error || 'Terjadi kesalahan yang tidak diketahui.'));
        }
    } catch (err) {
        console.error(err);
        alert('Gagal menyimpan menu. Periksa koneksi ke server atau lihat console untuk detail error.');
    }
}

async function toggleStokMenuAdmin(id_menu, status) {
    await fetch('api.php?action=toggle_stok_menu', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_menu, status })
    });
    loadMenuKelolaAdmin();
}

async function hapusMenuAdmin(id) {
    if (!confirm('Yakin ingin menghapus menu ini?')) return;
    await fetch('api.php?action=hapus_menu&id=' + id, { method: 'POST' });
    loadMenuKelolaAdmin();
}

function resetFormMenuAdmin() {
    document.getElementById('menu-form-title').innerText = 'Tambah Menu Baru';
    document.getElementById('edit-id-menu').value = '';
    document.getElementById('nama_menu').value = '';
    document.getElementById('deskripsi').value = '';
    document.getElementById('harga').value = '';
}

// ===========================================
// ===== STOK BAHAN =====
// ===========================================
async function loadStok() {
    const res = await fetch('api.php?action=get_stok');
    dataStok = await res.json();
    renderTabelStok();
}

function renderTabelStok() {
    const tbody = document.getElementById('stok-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';
    dataStok.forEach(item => {
        const menipis = item.stok_menipis == 1;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.nama_bahan}</td>
            <td>${parseFloat(item.jumlah_tersedia)} ${item.satuan}</td>
            <td>${parseFloat(item.batas_minimum)} ${item.satuan}</td>
            <td><span class="badge ${menipis ? 'badge-stok-menipis' : 'badge-stok-aman'}">${menipis ? 'Menipis' : 'Aman'}</span></td>
            <td>
                <button class="btn btn-warning" onclick="editStok(${item.id_stok})">Edit</button>
                <button class="btn btn-danger" onclick="hapusStok(${item.id_stok})">Hapus</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function editStok(id) {
    const item = dataStok.find(s => s.id_stok == id);
    document.getElementById('stok-form-title').innerText = 'Edit Bahan';
    document.getElementById('edit-id-stok').value = item.id_stok;
    document.getElementById('nama_bahan').value = item.nama_bahan;
    document.getElementById('satuan').value = item.satuan;
    document.getElementById('jumlah_tersedia').value = item.jumlah_tersedia;
    document.getElementById('batas_minimum').value = item.batas_minimum;
    window.scrollTo(0, 0);
}

async function saveStok() {
    const id = document.getElementById('edit-id-stok').value;
    const data = {
        nama_bahan: document.getElementById('nama_bahan').value,
        satuan: document.getElementById('satuan').value,
        jumlah_tersedia: document.getElementById('jumlah_tersedia').value || 0,
        batas_minimum: document.getElementById('batas_minimum').value || 0
    };

    if (!data.nama_bahan || !data.satuan) {
        alert('Nama bahan dan satuan wajib diisi!');
        return;
    }

    let url = 'api.php?action=tambah_stok';
    if (id) {
        data.id_stok = id;
        url = 'api.php?action=update_stok';
    }

    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const result = await res.json();
    if (result.success) {
        alert('Berhasil disimpan!');
        resetFormStok();
        loadStok();
    }
}

async function hapusStok(id) {
    if (!confirm('Yakin ingin menghapus bahan ini?')) return;
    const res = await fetch('api.php?action=hapus_stok&id=' + id, { method: 'POST' });
    const result = await res.json();
    if (!result.success) alert(result.error);
    loadStok();
}

function resetFormStok() {
    document.getElementById('stok-form-title').innerText = 'Tambah Bahan Baru';
    document.getElementById('edit-id-stok').value = '';
    document.getElementById('nama_bahan').value = '';
    document.getElementById('satuan').value = '';
    document.getElementById('jumlah_tersedia').value = '';
    document.getElementById('batas_minimum').value = '';
}

// ===========================================
// ===== SUPPLIER =====
// ===========================================
async function loadSupplier() {
    const res = await fetch('api.php?action=get_supplier');
    dataSupplier = await res.json();
    renderTabelSupplier();
    renderSupplierOptions();
}

function renderTabelSupplier() {
    const tbody = document.getElementById('supplier-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';
    dataSupplier.forEach(item => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.nama_supplier}</td>
            <td>${item.kategori || '-'}</td>
            <td>${item.telepon || '-'}</td>
            <td>${item.nama_kontak || '-'}</td>
            <td>
                <button class="btn btn-warning" onclick="editSupplier(${item.id_supplier})">Edit</button>
                <button class="btn btn-danger" onclick="hapusSupplier(${item.id_supplier})">Hapus</button>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function renderSupplierOptions() {
    const select = document.getElementById('bm_id_supplier');
    if (!select) return;
    select.innerHTML = '';
    dataSupplier.forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.id_supplier;
        opt.innerText = s.nama_supplier;
        select.appendChild(opt);
    });
}

function editSupplier(id) {
    const item = dataSupplier.find(s => s.id_supplier == id);
    document.getElementById('supplier-form-title').innerText = 'Edit Supplier';
    document.getElementById('edit-id-supplier').value = item.id_supplier;
    document.getElementById('nama_supplier').value = item.nama_supplier;
    document.getElementById('kategori_supplier').value = item.kategori || '';
    document.getElementById('telepon_supplier').value = item.telepon || '';
    document.getElementById('alamat_supplier').value = item.alamat || '';
    document.getElementById('nama_kontak_supplier').value = item.nama_kontak || '';
    window.scrollTo(0, 0);
}

async function saveSupplier() {
    const id = document.getElementById('edit-id-supplier').value;
    const data = {
        nama_supplier: document.getElementById('nama_supplier').value,
        kategori: document.getElementById('kategori_supplier').value,
        telepon: document.getElementById('telepon_supplier').value,
        alamat: document.getElementById('alamat_supplier').value,
        nama_kontak: document.getElementById('nama_kontak_supplier').value
    };

    if (!data.nama_supplier) {
        alert('Nama supplier wajib diisi!');
        return;
    }

    let url = 'api.php?action=tambah_supplier';
    if (id) {
        data.id_supplier = id;
        url = 'api.php?action=update_supplier';
    }

    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const result = await res.json();
    if (result.success) {
        alert('Berhasil disimpan!');
        resetFormSupplier();
        loadSupplier();
    }
}

async function hapusSupplier(id) {
    if (!confirm('Yakin ingin menghapus supplier ini?')) return;
    const res = await fetch('api.php?action=hapus_supplier&id=' + id, { method: 'POST' });
    const result = await res.json();
    if (!result.success) alert(result.error);
    loadSupplier();
}

function resetFormSupplier() {
    document.getElementById('supplier-form-title').innerText = 'Tambah Supplier Baru';
    document.getElementById('edit-id-supplier').value = '';
    document.getElementById('nama_supplier').value = '';
    document.getElementById('kategori_supplier').value = '';
    document.getElementById('telepon_supplier').value = '';
    document.getElementById('alamat_supplier').value = '';
    document.getElementById('nama_kontak_supplier').value = '';
}

// ===========================================
// ===== BARANG MASUK =====
// ===========================================
async function loadBarangMasuk() {
    const res = await fetch('api.php?action=get_barang_masuk');
    dataBarangMasuk = await res.json();
    renderTabelBarangMasuk();
    if (document.getElementById('bm-items-container').children.length === 0) {
        tambahBarisItemBM();
    }
}

function renderTabelBarangMasuk() {
    const tbody = document.getElementById('barang-masuk-table-body');
    tbody.innerHTML = '';
    dataBarangMasuk.forEach(item => {
        const waktu = new Date(item.waktu_masuk).toLocaleString('id-ID');
        const detailStr = item.items.map(d => `${d.nama_bahan} (${parseFloat(d.jumlah)} ${d.satuan})`).join(', ');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.kode_transaksi}</td>
            <td>${item.nama_supplier}</td>
            <td>Rp ${parseInt(item.total).toLocaleString('id-ID')}</td>
            <td>${waktu}</td>
            <td style="font-size:12px;">${detailStr}</td>
        `;
        tbody.appendChild(tr);
    });
}

function tambahBarisItemBM() {
    const container = document.getElementById('bm-items-container');
    const row = document.createElement('div');
    row.className = 'item-picker-row';

    let options = dataStok.map(s => `<option value="${s.id_stok}" data-satuan="${s.satuan}">${s.nama_bahan}</option>`).join('');

    row.innerHTML = `
        <select class="bm-item-stok">${options}</select>
        <input type="number" step="0.01" class="bm-item-jumlah" placeholder="Jumlah">
        <input type="number" class="bm-item-harga" placeholder="Harga satuan (Rp)">
        <button class="btn btn-danger" type="button" onclick="this.parentElement.remove()">✕</button>
    `;
    container.appendChild(row);
}

async function saveBarangMasuk() {
    const id_supplier = document.getElementById('bm_id_supplier').value;
    const catatan = document.getElementById('bm_catatan').value;

    const rows = document.querySelectorAll('#bm-items-container .item-picker-row');
    const items = [];
    rows.forEach(row => {
        const id_stok = row.querySelector('.bm-item-stok').value;
        const jumlah = parseFloat(row.querySelector('.bm-item-jumlah').value);
        const harga_satuan = parseInt(row.querySelector('.bm-item-harga').value);
        if (id_stok && jumlah > 0 && harga_satuan > 0) {
            items.push({ id_stok, jumlah, harga_satuan });
        }
    });

    if (!id_supplier || items.length === 0) {
        alert('Pilih supplier dan isi minimal 1 bahan dengan jumlah & harga yang valid!');
        return;
    }

    const res = await fetch('api.php?action=tambah_barang_masuk', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_supplier, catatan, items })
    });
    const result = await res.json();

    if (result.success) {
        alert('Barang masuk berhasil dicatat! Stok otomatis diperbarui.');
        document.getElementById('bm_catatan').value = '';
        document.getElementById('bm-items-container').innerHTML = '';
        tambahBarisItemBM();
        loadStok();
        loadBarangMasuk();
    } else {
        alert(result.error || 'Gagal menyimpan barang masuk');
    }
}

// ===========================================
// ===== KELUHAN TERKONFIRMASI (read-only) =====
// ===========================================
async function loadKeluhanAdmin() {
    const res = await fetch('api.php?action=get_keluhan_terkonfirmasi');
    dataKeluhanAdmin = await res.json();
    renderKeluhanAdmin();
}

function renderKeluhanAdmin() {
    const tbody = document.getElementById('keluhan-admin-table-body');
    tbody.innerHTML = '';

    if (dataKeluhanAdmin.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Belum ada keluhan yang dikonfirmasi kasir.</td></tr>';
        return;
    }

    dataKeluhanAdmin.forEach(k => {
        const waktu = new Date(k.waktu_keluhan).toLocaleString('id-ID');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${k.kode_keluhan}</td>
            <td>${k.nama_pelanggan}</td>
            <td style="max-width:250px;">${k.isi_keluhan}</td>
            <td><span class="badge badge-${k.status}">${k.status}</span></td>
            <td style="max-width:250px;">${k.tindak_lanjut || '-'}</td>
            <td>${k.nama_pencatat || '-'}</td>
            <td>${waktu}</td>
        `;
        tbody.appendChild(tr);
    });
}

// Auto refresh: stok bahan (realtime) tiap 5 detik saat tab aktif
setInterval(() => {
    if (document.getElementById('tab-bahan').classList.contains('active')) {
        loadStok();
    }
    if (document.getElementById('tab-keluhan').classList.contains('active')) {
        loadKeluhanAdmin();
    }
}, 5000);

window.onload = function() {
    loadStok();
};
