let dataStok = [];

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');

    if (tab === 'antrian') loadAntrian();
    if (tab === 'stok') loadStok();
}

// ===== ANTRIAN DAPUR =====
async function loadAntrian() {
    const res = await fetch('api.php?action=get_antrian_dapur');
    const data = await res.json();
    renderAntrian(data);
}

function renderAntrian(data) {
    const container = document.getElementById('antrian-container');

    if (data.length === 0) {
        container.innerHTML = '<div class="empty-state">Tidak ada antrian pesanan saat ini. 🎉</div>';
        return;
    }

    container.innerHTML = '';
    data.forEach(item => {
        const div = document.createElement('div');
        div.className = 'card-box';
        div.innerHTML = `
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <h4>${item.nama_menu} x${item.jumlah}</h4>
                    <p style="font-size:13px; color:#777;">${item.nomor_meja} - Pesanan #${item.id_pesanan}</p>
                    ${item.catatan ? `<p style="font-size:12px; color:#a8322f;">Catatan: ${item.catatan}</p>` : ''}
                    <span class="badge badge-${item.status_item}">${item.status_item}</span>
                </div>
                <div>
                    ${item.status_item === 'menunggu' ?
                        `<button class="btn btn-warning" onclick="updateStatus(${item.id_detail}, 'dimasak')">🔥 Mulai Masak</button>` : ''}
                    ${item.status_item === 'dimasak' ?
                        `<button class="btn btn-info" onclick="updateStatus(${item.id_detail}, 'siap')">✓ Selesai Masak</button>` : ''}
                </div>
            </div>
        `;
        container.appendChild(div);
    });
}

async function updateStatus(id_detail, status) {
    await fetch('api.php?action=update_status_item', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_detail, status })
    });
    loadAntrian();
}

// ===========================================
// ===== STOK BAHAN (Realtime, read-only bagi Koki) =====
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
        `;
        tbody.appendChild(tr);
    });
}

// Auto refresh antrian dapur setiap 5 detik, dan stok bahan setiap 5 detik (realtime)
setInterval(() => {
    if (document.getElementById('tab-antrian').classList.contains('active')) {
        loadAntrian();
    }
    if (document.getElementById('tab-stok').classList.contains('active')) {
        loadStok();
    }
}, 5000);

window.onload = function() {
    loadAntrian();
    loadStok();
};