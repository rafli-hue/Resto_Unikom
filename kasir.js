let currentIdPesanan = null;

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');

    if (tab === 'bayar') loadSiapBayar();
    if (tab === 'keluhan') loadKeluhan();
}

// ===== PEMBAYARAN =====
async function loadSiapBayar() {
    const res = await fetch('api.php?action=get_siap_bayar');
    const data = await res.json();
    renderSiapBayar(data);
}

function renderSiapBayar(data) {
    const container = document.getElementById('bayar-container');

    if (data.length === 0) {
        container.innerHTML = '<div class="empty-state">Tidak ada pesanan yang menunggu pembayaran.</div>';
        return;
    }

    container.innerHTML = '';
    data.forEach(p => {
        const div = document.createElement('div');
        div.className = 'card-box';
        div.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h4>${p.nomor_meja} - Pesanan #${p.id_pesanan}</h4>
                    <p style="font-size:13px; color:#777;">${p.jumlah_pelanggan} orang</p>
                </div>
                <button class="btn btn-primary" onclick="lihatDetail(${p.id_pesanan})">Lihat & Proses Bayar</button>
            </div>
        `;
        container.appendChild(div);
    });
}

async function lihatDetail(id_pesanan) {
    currentIdPesanan = id_pesanan;
    const res = await fetch('api.php?action=get_detail_pesanan&id_pesanan=' + id_pesanan);
    const data = await res.json();

    let itemsHtml = '';
    data.items.forEach(item => {
        itemsHtml += `
            <div class="nota-row">
                <span>${item.nama_menu} x${item.jumlah}</span>
                <span>Rp ${parseInt(item.subtotal).toLocaleString('id-ID')}</span>
            </div>
        `;
    });

    document.getElementById('nota-content').innerHTML = `
        <div class="nota">
            <h3 style="text-align:center;">RESTO UNIKOM</h3>
            <p style="text-align:center; font-size:12px;">${data.pesanan.nomor_meja} - #${data.pesanan.id_pesanan}</p>
            <hr>
            ${itemsHtml}
            <hr>
            <div class="nota-row" style="font-weight:bold; font-size:15px;">
                <span>TOTAL</span>
                <span>Rp ${parseInt(data.total).toLocaleString('id-ID')}</span>
            </div>
        </div>

        <div class="form-group" style="margin-top:20px;">
            <label>Metode Pembayaran</label>
            <select id="metode_bayar">
                <option value="Tunai">Tunai</option>
                <option value="QRIS">QRIS</option>
                <option value="Kartu Debit">Kartu Debit</option>
            </select>
        </div>

        <button class="btn btn-success" style="width:100%; padding:12px;" onclick="prosesBayar()">✓ Konfirmasi Pembayaran</button>
    `;

    document.getElementById('bayar-modal').classList.add('active');
    document.getElementById('overlay').classList.add('active');
}

async function prosesBayar() {
    const metode_bayar = document.getElementById('metode_bayar').value;

    const res = await fetch('api.php?action=proses_bayar', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_pesanan: currentIdPesanan, metode_bayar })
    });
    const result = await res.json();

    if (result.success) {
        alert(`Pembayaran berhasil! Total: Rp ${result.total.toLocaleString('id-ID')}`);
        closeModal();
        loadSiapBayar();
    }
}

function closeModal() {
    document.getElementById('bayar-modal').classList.remove('active');
    document.getElementById('overlay').classList.remove('active');
}

// ===== KELUHAN =====
let dataKeluhan = [];

async function loadKeluhan() {
    const res = await fetch('api.php?action=get_keluhan');
    dataKeluhan = await res.json();
    renderKeluhan();
}

function renderKeluhan() {
    const tbody = document.getElementById('keluhan-table-body');
    tbody.innerHTML = '';
    dataKeluhan.forEach(k => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${k.kode_keluhan}</td>
            <td>${k.nama_pelanggan}</td>
            <td style="max-width:250px;">${k.isi_keluhan}</td>
            <td><span class="badge badge-${k.status}">${k.status}</span></td>
            <td style="font-size:12px;">${k.tindak_lanjut || '-'}</td>
            <td>
                ${k.status !== 'selesai' ?
                    `<button class="btn btn-primary" onclick="bukaProsesKeluhan(${k.id_keluhan})">Tangani</button>` :
                    '<span style="color:#28a745;">✓ Selesai</span>'}
            </td>
        `;
        tbody.appendChild(tr);
    });
}

async function saveKeluhan() {
    const nama_pelanggan = document.getElementById('keluhan_nama').value;
    const isi_keluhan = document.getElementById('keluhan_isi').value;

    if (!nama_pelanggan || !isi_keluhan) {
        alert('Nama pelanggan dan isi keluhan wajib diisi!');
        return;
    }

    const res = await fetch('api.php?action=tambah_keluhan', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nama_pelanggan, isi_keluhan })
    });
    const result = await res.json();

    if (result.success) {
        alert('Keluhan berhasil dicatat: ' + result.kode_keluhan);
        document.getElementById('keluhan_nama').value = '';
        document.getElementById('keluhan_isi').value = '';
        loadKeluhan();
    }
}

function bukaProsesKeluhan(id) {
    const k = dataKeluhan.find(x => x.id_keluhan == id);
    document.getElementById('proses-id-keluhan').value = k.id_keluhan;
    document.getElementById('proses-status-keluhan').value = k.status === 'baru' ? 'diproses' : k.status;
    document.getElementById('proses-tindak-lanjut').value = k.tindak_lanjut || '';
    document.getElementById('keluhan-modal').classList.add('active');
    document.getElementById('overlay').classList.add('active');
}

function closeKeluhanModal() {
    document.getElementById('keluhan-modal').classList.remove('active');
    document.getElementById('overlay').classList.remove('active');
}

async function prosesKeluhan() {
    const id_keluhan = document.getElementById('proses-id-keluhan').value;
    const status = document.getElementById('proses-status-keluhan').value;
    const tindak_lanjut = document.getElementById('proses-tindak-lanjut').value;

    const res = await fetch('api.php?action=update_keluhan', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_keluhan, status, tindak_lanjut })
    });
    const result = await res.json();

    if (result.success) {
        alert('Keluhan berhasil diperbarui!');
        closeKeluhanModal();
        loadKeluhan();
    }
}

window.onload = function() {
    loadSiapBayar();
};

// Auto refresh setiap 8 detik untuk tab Pembayaran
setInterval(() => {
    if (document.getElementById('tab-bayar').classList.contains('active')) {
        loadSiapBayar();
    }
}, 8000);