let dataMeja = [];
let dataMenu = [];
let dataKategori = [];
let pilihanMenu = {}; // {id_menu: jumlah}
let filterKategoriAktif = 'semua';
let filterKategoriViewAktif = 'semua';

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');

    if (tab === 'pesanan') loadPesananAktif();
    if (tab === 'menu') renderMenuView();
}

async function loadMeja() {
    const res = await fetch('api.php?action=get_meja');
    dataMeja = await res.json();
    renderMeja();
}

function renderMeja() {
    const container = document.getElementById('meja-container');
    container.innerHTML = '';

    dataMeja.forEach(m => {
        const div = document.createElement('div');
        div.className = `meja-card ${m.status}`;
        div.innerHTML = `
            <div class="meja-icon">🪑</div>
            <strong>${m.nomor_meja}</strong>
            <span class="meja-status status-${m.status}">${m.status === 'kosong' ? 'Kosong' : 'Terisi'}</span>
        `;
        if (m.status === 'kosong') {
            div.onclick = () => openOrderModal(m.id_meja, m.nomor_meja);
        }
        container.appendChild(div);
    });
}

async function loadMenuData() {
    const res = await fetch('api.php?action=get_menu');
    dataMenu = await res.json();

    const resKategori = await fetch('api.php?action=get_kategori');
    dataKategori = await resKategori.json();
}

function openOrderModal(id_meja, nomor_meja) {
    document.getElementById('modal-id-meja').value = id_meja;
    document.getElementById('modal-meja-nama').innerText = nomor_meja;
    document.getElementById('jumlah_pelanggan').value = 1;
    pilihanMenu = {};
    filterKategoriAktif = 'semua';

    renderKategoriFilter();
    renderMenuPicker();
    document.getElementById('order-modal').classList.add('active');
    document.getElementById('overlay').classList.add('active');
}

function renderKategoriFilter() {
    const container = document.getElementById('kategori-filter');
    if (!container) return;
    container.innerHTML = '';

    const btnSemua = document.createElement('button');
    btnSemua.type = 'button';
    btnSemua.className = 'kategori-chip' + (filterKategoriAktif === 'semua' ? ' active' : '');
    btnSemua.innerText = 'Semua';
    btnSemua.onclick = () => pilihKategoriFilter('semua');
    container.appendChild(btnSemua);

    dataKategori.forEach(k => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'kategori-chip' + (filterKategoriAktif == k.id_kategori ? ' active' : '');
        btn.innerText = k.nama_kategori;
        btn.onclick = () => pilihKategoriFilter(k.id_kategori);
        container.appendChild(btn);
    });
}

function pilihKategoriFilter(id_kategori) {
    filterKategoriAktif = id_kategori;
    renderKategoriFilter();
    renderMenuPicker();
}

function renderMenuPicker() {
    const container = document.getElementById('menu-pick-list');
    container.innerHTML = '';

    const menuDitampilkan = filterKategoriAktif === 'semua'
        ? dataMenu
        : dataMenu.filter(m => m.id_kategori == filterKategoriAktif);

    if (menuDitampilkan.length === 0) {
        container.innerHTML = '<div class="empty-state">Tidak ada menu di kategori ini.</div>';
        return;
    }

    menuDitampilkan.forEach(m => {
        const habis = m.status === 'habis';
        const jumlahDipilih = pilihanMenu[m.id_menu] ? pilihanMenu[m.id_menu].jumlah : 0;
        const div = document.createElement('div');
        div.className = 'menu-pick-item' + (habis ? ' disabled' : '');
        div.innerHTML = `
            <div>
                <strong>${m.nama_menu}</strong> ${habis ? '<span class="badge badge-habis">Habis</span>' : ''}<br>
                ${m.deskripsi ? `<small style="color:#777;">${m.deskripsi}</small><br>` : ''}
                <small>Rp ${parseInt(m.harga).toLocaleString('id-ID')}</small>
            </div>
            <input type="number" class="qty-input" min="0" value="${jumlahDipilih}" ${habis ? 'disabled' : ''}
                onchange="updateQty(${m.id_menu}, ${m.harga}, this.value)">
        `;
        container.appendChild(div);
    });
    updateTotal();
}

// ===== TAB MENU (Lihat saja, tanpa perlu pilih meja) =====
function renderMenuView() {
    renderMenuViewKategoriFilter();
    renderMenuViewList();
}

function renderMenuViewKategoriFilter() {
    const container = document.getElementById('menu-view-kategori-filter');
    if (!container) return;
    container.innerHTML = '';

    const btnSemua = document.createElement('button');
    btnSemua.type = 'button';
    btnSemua.className = 'kategori-chip' + (filterKategoriViewAktif === 'semua' ? ' active' : '');
    btnSemua.innerText = 'Semua';
    btnSemua.onclick = () => pilihKategoriViewFilter('semua');
    container.appendChild(btnSemua);

    dataKategori.forEach(k => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'kategori-chip' + (filterKategoriViewAktif == k.id_kategori ? ' active' : '');
        btn.innerText = k.nama_kategori;
        btn.onclick = () => pilihKategoriViewFilter(k.id_kategori);
        container.appendChild(btn);
    });
}

function pilihKategoriViewFilter(id_kategori) {
    filterKategoriViewAktif = id_kategori;
    renderMenuViewKategoriFilter();
    renderMenuViewList();
}

function renderMenuViewList() {
    const container = document.getElementById('menu-view-list');
    if (!container) return;
    container.innerHTML = '';

    const menuDitampilkan = filterKategoriViewAktif === 'semua'
        ? dataMenu
        : dataMenu.filter(m => m.id_kategori == filterKategoriViewAktif);

    if (menuDitampilkan.length === 0) {
        container.innerHTML = '<div class="empty-state">Tidak ada menu di kategori ini.</div>';
        return;
    }

    menuDitampilkan.forEach(m => {
        const habis = m.status === 'habis';
        const div = document.createElement('div');
        div.className = 'menu-view-card' + (habis ? ' disabled' : '');
        div.innerHTML = `
            <div class="menu-view-card-header">
                <strong>${m.nama_menu}</strong>
                ${habis ? '<span class="badge badge-habis">Habis</span>' : '<span class="badge badge-tersedia">Tersedia</span>'}
            </div>
            ${m.deskripsi ? `<p class="menu-view-desc">${m.deskripsi}</p>` : ''}
            <div class="menu-view-footer">
                <span class="menu-view-kategori">${m.nama_kategori || ''}</span>
                <span class="menu-view-harga">Rp ${parseInt(m.harga).toLocaleString('id-ID')}</span>
            </div>
        `;
        container.appendChild(div);
    });
}

function updateQty(id_menu, harga, jumlah) {
    jumlah = parseInt(jumlah);
    if (jumlah > 0) {
        pilihanMenu[id_menu] = { jumlah: jumlah, harga: harga };
    } else {
        delete pilihanMenu[id_menu];
    }
    updateTotal();
}

function updateTotal() {
    let total = 0;
    for (const key in pilihanMenu) {
        total += pilihanMenu[key].jumlah * pilihanMenu[key].harga;
    }
    document.getElementById('order-total').innerText = total.toLocaleString('id-ID');
}

async function submitPesanan() {
    const id_meja = document.getElementById('modal-id-meja').value;
    const jumlah_pelanggan = document.getElementById('jumlah_pelanggan').value;

    const items = [];
    for (const id_menu in pilihanMenu) {
        items.push({
            id_menu: id_menu,
            jumlah: pilihanMenu[id_menu].jumlah,
            harga: pilihanMenu[id_menu].harga
        });
    }

    if (items.length === 0) {
        alert('Pilih minimal 1 menu!');
        return;
    }

    const res = await fetch('api.php?action=buat_pesanan', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_meja, jumlah_pelanggan, items })
    });
    const result = await res.json();

    if (result.success) {
        alert('Pesanan berhasil dibuat!');
        closeModal();
        loadMeja();
    } else {
        alert('Gagal: ' + result.error);
    }
}

function closeModal() {
    document.getElementById('order-modal').classList.remove('active');
    document.getElementById('overlay').classList.remove('active');
}

// ===== PESANAN AKTIF =====
async function loadPesananAktif() {
    const res = await fetch('api.php?action=get_pesanan_aktif');
    const data = await res.json();
    renderPesananAktif(data);
}

function renderPesananAktif(data) {
    const container = document.getElementById('pesanan-container');

    if (data.length === 0) {
        container.innerHTML = '<div class="empty-state">Tidak ada pesanan aktif saat ini.</div>';
        return;
    }

    container.innerHTML = '';
    data.forEach(p => {
        const semuaDisajikan = p.items.every(i => i.status_item === 'disajikan');

        let itemsHtml = '';
        p.items.forEach(item => {
            itemsHtml += `
                <tr>
                    <td>${item.nama_menu}</td>
                    <td>${item.jumlah}</td>
                    <td><span class="badge badge-${item.status_item}">${item.status_item}</span></td>
                    <td>
                        ${item.status_item === 'siap' ?
                            `<button class="btn btn-success" onclick="tandaiDisajikan(${item.id_detail})">✓ Sudah Disajikan</button>` :
                            '-'}
                    </td>
                </tr>
            `;
        });

        const div = document.createElement('div');
        div.className = 'card-box';
        div.innerHTML = `
            <h4>${p.nomor_meja} - Pesanan #${p.id_pesanan} (${p.jumlah_pelanggan} orang)</h4>
            <table>
                <thead><tr><th>Menu</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>${itemsHtml}</tbody>
            </table>
            <div style="margin-top:15px; text-align:right;">
                <button class="btn btn-primary" ${!semuaDisajikan ? 'disabled' : ''} 
                    onclick="kirimKeKasir(${p.id_pesanan})">
                    💳 Kirim ke Kasir
                </button>
            </div>
        `;
        container.appendChild(div);
    });
}

async function tandaiDisajikan(id_detail) {
    await fetch('api.php?action=tandai_disajikan', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_detail })
    });
    loadPesananAktif();
}

async function kirimKeKasir(id_pesanan) {
    const res = await fetch('api.php?action=kirim_ke_kasir', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_pesanan })
    });
    const result = await res.json();

    if (result.success) {
        alert('Pesanan dikirim ke kasir untuk pembayaran!');
        loadPesananAktif();
    } else {
        alert('Gagal: ' + result.error);
    }
}

// Auto refresh setiap 5 detik untuk lihat update dari koki
setInterval(() => {
    if (document.getElementById('tab-pesanan').classList.contains('active')) {
        loadPesananAktif();
    }
}, 5000);

window.onload = function() {
    loadMeja();
    loadMenuData();
};