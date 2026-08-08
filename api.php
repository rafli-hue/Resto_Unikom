<?php
require_once 'config.php';
header("Content-Type: application/json");

if (!isset($_SESSION['id_user'])) {
    echo json_encode(["error" => "Belum login"]);
    exit;
}

$action = $_GET['action'] ?? '';
$role   = $_SESSION['role'];

ob_start();

switch ($action) {
    // ===== UMUM =====
    case 'get_meja': getMeja($conn); break;
    case 'get_menu': getMenu($conn); break;
    case 'get_kategori': getKategori($conn); break;

    // ===== PELAYAN =====
    case 'buat_pesanan': if($role=='pelayan') buatPesanan($conn); break;
    case 'get_pesanan_aktif': if($role=='pelayan') getPesananAktif($conn); break;
    case 'tandai_disajikan': if($role=='pelayan') tandaiDisajikan($conn); break;
    case 'kirim_ke_kasir': if($role=='pelayan') kirimKeKasir($conn); break;

    // ===== ADMIN (Kelola Menu) =====
    case 'tambah_menu': if($role=='admin') tambahMenu($conn); break;
    case 'update_menu': if($role=='admin') updateMenu($conn); break;
    case 'hapus_menu': if($role=='admin') hapusMenu($conn); break;
    case 'toggle_stok_menu': if($role=='admin') toggleStokMenu($conn); break;

    // ===== KOKI =====
    case 'get_antrian_dapur': if($role=='koki') getAntrianDapur($conn); break;
    case 'update_status_item': if($role=='koki') updateStatusItem($conn); break;

    // ===== KASIR =====
    case 'get_siap_bayar': if($role=='kasir') getSiapBayar($conn); break;
    case 'get_detail_pesanan': if($role=='kasir') getDetailPesanan($conn); break;
    case 'proses_bayar': if($role=='kasir') prosesBayar($conn); break;

    // ===== LAPORAN PENDAPATAN (ADMIN) =====
    case 'get_laporan': if($role=='admin') getLaporan($conn); break;

    // ===== STOK BAHAN (dikelola ADMIN, dipantau realtime oleh KOKI) =====
    case 'get_stok': if($role=='admin' || $role=='koki') getStok($conn); break;
    case 'tambah_stok': if($role=='admin') tambahStok($conn); break;
    case 'update_stok': if($role=='admin') updateStok($conn); break;
    case 'hapus_stok': if($role=='admin') hapusStok($conn); break;

    // ===== SUPPLIER (ADMIN) =====
    case 'get_supplier': if($role=='admin') getSupplier($conn); break;
    case 'tambah_supplier': if($role=='admin') tambahSupplier($conn); break;
    case 'update_supplier': if($role=='admin') updateSupplier($conn); break;
    case 'hapus_supplier': if($role=='admin') hapusSupplier($conn); break;

    // ===== BARANG MASUK (ADMIN) =====
    case 'get_barang_masuk': if($role=='admin') getBarangMasuk($conn); break;
    case 'tambah_barang_masuk': if($role=='admin') tambahBarangMasuk($conn); break;

    // ===== KELUHAN (KASIR & PELAYAN mencatat/menangani, ADMIN memantau yang sudah dikonfirmasi) =====
    case 'get_keluhan': if($role=='kasir' || $role=='pelayan') getKeluhan($conn); break;
    case 'tambah_keluhan': if($role=='kasir' || $role=='pelayan') tambahKeluhan($conn); break;
    case 'update_keluhan': if($role=='kasir') updateKeluhan($conn); break;
    case 'get_keluhan_terkonfirmasi': if($role=='admin') getKeluhanTerkonfirmasi($conn); break;

    default:
        echo json_encode(["error" => "Action tidak valid atau akses ditolak"]);
}

// Jika action cocok tapi role tidak diizinkan (blok "if" di atas tidak
// mengeksekusi fungsi apa pun), belum ada output apa pun ke response.
// Tangkap kondisi ini supaya frontend selalu menerima JSON yang valid
// alih-alih respons kosong yang gagal di-parse oleh fetch().
$bufferedOutput = ob_get_clean();
if ($bufferedOutput === '') {
    echo json_encode(["success" => false, "error" => "Akses ditolak untuk role ini."]);
} else {
    echo $bufferedOutput;
}

// ===========================================
// FUNGSI UMUM
// ===========================================
function getMeja($conn) {
    $result = $conn->query("SELECT * FROM meja ORDER BY id_meja");
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function getMenu($conn) {
    $sql = "SELECT m.*, k.nama_kategori FROM menu m 
            LEFT JOIN kategori_menu k ON m.id_kategori = k.id_kategori
            ORDER BY m.id_menu DESC";
    $result = $conn->query($sql);
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function getKategori($conn) {
    $result = $conn->query("SELECT * FROM kategori_menu");
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

// ===========================================
// FUNGSI PELAYAN
// ===========================================
function buatPesanan($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_meja = $input['id_meja'];
    $jumlah_pelanggan = $input['jumlah_pelanggan'];
    $items = $input['items'];
    $id_pelayan = $_SESSION['id_user'];

    if (empty($items)) {
        echo json_encode(["success" => false, "error" => "Tidak ada item dipesan"]);
        return;
    }

    $stmt = $conn->prepare("INSERT INTO pesanan (id_meja, id_pelayan, jumlah_pelanggan) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $id_meja, $id_pelayan, $jumlah_pelanggan);
    $stmt->execute();
    $id_pesanan = $conn->insert_id;

    foreach ($items as $item) {
        $subtotal = $item['harga'] * $item['jumlah'];
        $catatan = $item['catatan'] ?? '';
        $stmt2 = $conn->prepare("INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, catatan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt2->bind_param("iiisi", $id_pesanan, $item['id_menu'], $item['jumlah'], $catatan, $subtotal);
        $stmt2->execute();
    }

    $conn->query("UPDATE meja SET status='terisi' WHERE id_meja=$id_meja");

    echo json_encode(["success" => true, "id_pesanan" => $id_pesanan]);
}

function getPesananAktif($conn) {
    $sql = "SELECT p.*, m.nomor_meja FROM pesanan p
            JOIN meja m ON p.id_meja = m.id_meja
            WHERE p.status = 'berlangsung'
            ORDER BY p.waktu_pesan ASC";
    $result = $conn->query($sql);
    $pesanan = [];

    while ($row = $result->fetch_assoc()) {
        $detail_sql = "SELECT d.*, mn.nama_menu FROM detail_pesanan d
                        JOIN menu mn ON d.id_menu = mn.id_menu
                        WHERE d.id_pesanan = " . $row['id_pesanan'];
        $detail_result = $conn->query($detail_sql);
        $items = [];
        while ($d = $detail_result->fetch_assoc()) $items[] = $d;

        $row['items'] = $items;
        $pesanan[] = $row;
    }

    echo json_encode($pesanan);
}

function tandaiDisajikan($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_detail = $input['id_detail'];
    $conn->query("UPDATE detail_pesanan SET status_item='disajikan' WHERE id_detail=$id_detail");
    echo json_encode(["success" => true]);
}

function kirimKeKasir($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_pesanan = $input['id_pesanan'];

    // Cek semua item sudah disajikan
    $cek = $conn->query("SELECT COUNT(*) as belum FROM detail_pesanan WHERE id_pesanan=$id_pesanan AND status_item != 'disajikan'");
    $belum = $cek->fetch_assoc()['belum'];

    if ($belum > 0) {
        echo json_encode(["success" => false, "error" => "Masih ada pesanan yang belum disajikan"]);
        return;
    }

    $conn->query("UPDATE pesanan SET status='siap_bayar' WHERE id_pesanan=$id_pesanan");
    echo json_encode(["success" => true]);
}

// ===========================================
// FUNGSI KOKI
// ===========================================
function tambahMenu($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    $nama_menu   = trim($input['nama_menu'] ?? '');
    $deskripsi   = trim($input['deskripsi'] ?? '');
    $harga       = (int) preg_replace('/[^0-9]/', '', (string)($input['harga'] ?? 0));
    $id_kategori = (int) ($input['id_kategori'] ?? 0);

    if ($nama_menu === '' || $harga <= 0 || $id_kategori <= 0) {
        echo json_encode(["success" => false, "error" => "Nama menu, harga, dan kategori wajib diisi dengan benar."]);
        return;
    }

    $stmt = $conn->prepare("INSERT INTO menu (nama_menu, deskripsi, harga, id_kategori, status) VALUES (?, ?, ?, ?, 'tersedia')");
    $stmt->bind_param("ssii", $nama_menu, $deskripsi, $harga, $id_kategori);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => "Gagal menyimpan menu: " . $stmt->error]);
    }
}

function updateMenu($conn) {
    $input = json_decode(file_get_contents('php://input'), true);

    $nama_menu   = trim($input['nama_menu'] ?? '');
    $deskripsi   = trim($input['deskripsi'] ?? '');
    $harga       = (int) preg_replace('/[^0-9]/', '', (string)($input['harga'] ?? 0));
    $id_kategori = (int) ($input['id_kategori'] ?? 0);
    $id_menu     = (int) ($input['id_menu'] ?? 0);

    if ($nama_menu === '' || $harga <= 0 || $id_kategori <= 0 || $id_menu <= 0) {
        echo json_encode(["success" => false, "error" => "Nama menu, harga, dan kategori wajib diisi dengan benar."]);
        return;
    }

    $stmt = $conn->prepare("UPDATE menu SET nama_menu=?, deskripsi=?, harga=?, id_kategori=? WHERE id_menu=?");
    $stmt->bind_param("ssiii", $nama_menu, $deskripsi, $harga, $id_kategori, $id_menu);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => "Gagal memperbarui menu: " . $stmt->error]);
    }
}

function hapusMenu($conn) {
    $id = $_GET['id'];
    $conn->query("DELETE FROM menu WHERE id_menu=$id");
    echo json_encode(["success" => true]);
}

function toggleStokMenu($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id_menu'];
    $status = $input['status']; // tersedia / habis
    $conn->query("UPDATE menu SET status='$status' WHERE id_menu=$id");
    echo json_encode(["success" => true]);
}

function getAntrianDapur($conn) {
    $sql = "SELECT d.*, mn.nama_menu, p.id_pesanan, mj.nomor_meja
            FROM detail_pesanan d
            JOIN menu mn ON d.id_menu = mn.id_menu
            JOIN pesanan p ON d.id_pesanan = p.id_pesanan
            JOIN meja mj ON p.id_meja = mj.id_meja
            WHERE d.status_item IN ('menunggu','dimasak')
            AND p.status = 'berlangsung'
            ORDER BY p.waktu_pesan ASC";
    $result = $conn->query($sql);
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function updateStatusItem($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_detail = $input['id_detail'];
    $status = $input['status']; // dimasak / siap
    $conn->query("UPDATE detail_pesanan SET status_item='$status' WHERE id_detail=$id_detail");
    echo json_encode(["success" => true]);
}

// ===========================================
// FUNGSI KASIR
// ===========================================
function getSiapBayar($conn) {
    $sql = "SELECT p.*, m.nomor_meja FROM pesanan p
            JOIN meja m ON p.id_meja = m.id_meja
            WHERE p.status = 'siap_bayar'
            ORDER BY p.waktu_pesan ASC";
    $result = $conn->query($sql);
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function getDetailPesanan($conn) {
    $id_pesanan = $_GET['id_pesanan'];
    $sql = "SELECT d.*, mn.nama_menu FROM detail_pesanan d
            JOIN menu mn ON d.id_menu = mn.id_menu
            WHERE d.id_pesanan = $id_pesanan";
    $result = $conn->query($sql);
    $items = [];
    $total = 0;
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
        $total += $row['subtotal'];
    }

    $pesanan_sql = $conn->query("SELECT p.*, m.nomor_meja FROM pesanan p JOIN meja m ON p.id_meja=m.id_meja WHERE p.id_pesanan=$id_pesanan");
    $pesanan = $pesanan_sql->fetch_assoc();

    echo json_encode(["pesanan" => $pesanan, "items" => $items, "total" => $total]);
}

function prosesBayar($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_pesanan = $input['id_pesanan'];
    $metode = $input['metode_bayar'];
    $id_kasir = $_SESSION['id_user'];

    $detail_sql = $conn->query("SELECT SUM(subtotal) as total FROM detail_pesanan WHERE id_pesanan=$id_pesanan");
    $total = $detail_sql->fetch_assoc()['total'];

    $stmt = $conn->prepare("INSERT INTO pembayaran (id_pesanan, id_kasir, total_harga, metode_bayar) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $id_pesanan, $id_kasir, $total, $metode);
    $stmt->execute();

    $conn->query("UPDATE pesanan SET status='selesai' WHERE id_pesanan=$id_pesanan");

    $pesanan_data = $conn->query("SELECT id_meja FROM pesanan WHERE id_pesanan=$id_pesanan")->fetch_assoc();
    $conn->query("UPDATE meja SET status='kosong' WHERE id_meja=" . $pesanan_data['id_meja']);

    echo json_encode(["success" => true, "id_pembayaran" => $conn->insert_id, "total" => $total]);
}

function getLaporan($conn) {
    $periode = $_GET['periode'] ?? 'harian';

    switch ($periode) {
        case 'harian':
            $group = "DATE(waktu_bayar)";
            $limit = "WHERE waktu_bayar >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'mingguan':
            $group = "YEARWEEK(waktu_bayar)";
            $limit = "WHERE waktu_bayar >= DATE_SUB(NOW(), INTERVAL 8 WEEK)";
            break;
        case 'bulanan':
            $group = "DATE_FORMAT(waktu_bayar, '%Y-%m')";
            $limit = "WHERE waktu_bayar >= DATE_SUB(NOW(), INTERVAL 12 MONTH)";
            break;
        case 'tahunan':
            $group = "YEAR(waktu_bayar)";
            $limit = "";
            break;
        default:
            $group = "DATE(waktu_bayar)";
            $limit = "";
    }

    $sql = "SELECT $group as periode, SUM(total_harga) as total, COUNT(*) as jumlah_transaksi
            FROM pembayaran $limit
            GROUP BY periode ORDER BY periode ASC";
    $result = $conn->query($sql);
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;

    // Total keseluruhan
    $total_all = $conn->query("SELECT SUM(total_harga) as total, COUNT(*) as jumlah FROM pembayaran $limit")->fetch_assoc();

    echo json_encode(["chart" => $data, "summary" => $total_all]);
}

// ===========================================
// FUNGSI STOK BAHAN (KOKI)
// ===========================================
function getStok($conn) {
    $result = $conn->query("SELECT *, IF(jumlah_tersedia <= batas_minimum, 1, 0) AS stok_menipis FROM stok ORDER BY nama_bahan ASC");
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function tambahStok($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("INSERT INTO stok (nama_bahan, satuan, jumlah_tersedia, batas_minimum) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssdd", $input['nama_bahan'], $input['satuan'], $input['jumlah_tersedia'], $input['batas_minimum']);
    $stmt->execute();
    echo json_encode(["success" => true]);
}

function updateStok($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE stok SET nama_bahan=?, satuan=?, jumlah_tersedia=?, batas_minimum=? WHERE id_stok=?");
    $stmt->bind_param("ssddi", $input['nama_bahan'], $input['satuan'], $input['jumlah_tersedia'], $input['batas_minimum'], $input['id_stok']);
    $stmt->execute();
    echo json_encode(["success" => true]);
}

function hapusStok($conn) {
    $id = (int)$_GET['id'];
    $cek = $conn->query("SELECT COUNT(*) as jumlah FROM detail_barang_masuk WHERE id_stok=$id")->fetch_assoc();
    if ($cek['jumlah'] > 0) {
        echo json_encode(["success" => false, "error" => "Bahan ini sudah punya riwayat barang masuk, tidak bisa dihapus."]);
        return;
    }
    $conn->query("DELETE FROM stok WHERE id_stok=$id");
    echo json_encode(["success" => true]);
}

// ===========================================
// FUNGSI SUPPLIER (KOKI)
// ===========================================
function getSupplier($conn) {
    $result = $conn->query("SELECT * FROM supplier ORDER BY nama_supplier ASC");
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function tambahSupplier($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("INSERT INTO supplier (nama_supplier, kategori, telepon, alamat, nama_kontak) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $input['nama_supplier'], $input['kategori'], $input['telepon'], $input['alamat'], $input['nama_kontak']);
    $stmt->execute();
    echo json_encode(["success" => true]);
}

function updateSupplier($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE supplier SET nama_supplier=?, kategori=?, telepon=?, alamat=?, nama_kontak=? WHERE id_supplier=?");
    $stmt->bind_param("sssssi", $input['nama_supplier'], $input['kategori'], $input['telepon'], $input['alamat'], $input['nama_kontak'], $input['id_supplier']);
    $stmt->execute();
    echo json_encode(["success" => true]);
}

function hapusSupplier($conn) {
    $id = (int)$_GET['id'];
    $cek = $conn->query("SELECT COUNT(*) as jumlah FROM barang_masuk WHERE id_supplier=$id")->fetch_assoc();
    if ($cek['jumlah'] > 0) {
        echo json_encode(["success" => false, "error" => "Supplier ini sudah punya riwayat barang masuk, tidak bisa dihapus."]);
        return;
    }
    $conn->query("DELETE FROM supplier WHERE id_supplier=$id");
    echo json_encode(["success" => true]);
}

// ===========================================
// FUNGSI BARANG MASUK (KOKI)
// ===========================================
function getBarangMasuk($conn) {
    $sql = "SELECT bm.*, s.nama_supplier FROM barang_masuk bm
            JOIN supplier s ON bm.id_supplier = s.id_supplier
            ORDER BY bm.waktu_masuk DESC";
    $result = $conn->query($sql);
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $detail_sql = $conn->query("SELECT d.*, st.nama_bahan, st.satuan FROM detail_barang_masuk d
                                     JOIN stok st ON d.id_stok = st.id_stok
                                     WHERE d.id_barang_masuk = " . $row['id_barang_masuk']);
        $items = [];
        while ($d = $detail_sql->fetch_assoc()) $items[] = $d;
        $row['items'] = $items;
        $data[] = $row;
    }
    echo json_encode($data);
}

function tambahBarangMasuk($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_supplier = $input['id_supplier'];
    $catatan = $input['catatan'] ?? '';
    $items = $input['items'];

    if (empty($items)) {
        echo json_encode(["success" => false, "error" => "Tidak ada bahan yang dimasukkan"]);
        return;
    }

    $kode_transaksi = 'BM-' . date('YmdHis');
    $total = 0;
    foreach ($items as $item) $total += $item['jumlah'] * $item['harga_satuan'];

    $stmt = $conn->prepare("INSERT INTO barang_masuk (id_supplier, kode_transaksi, total, catatan) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isis", $id_supplier, $kode_transaksi, $total, $catatan);
    $stmt->execute();
    $id_barang_masuk = $conn->insert_id;

    foreach ($items as $item) {
        $subtotal = $item['jumlah'] * $item['harga_satuan'];
        $stmt2 = $conn->prepare("INSERT INTO detail_barang_masuk (id_barang_masuk, id_stok, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt2->bind_param("iiddi", $id_barang_masuk, $item['id_stok'], $item['jumlah'], $item['harga_satuan'], $subtotal);
        $stmt2->execute();

        // Update stok tersedia otomatis
        $conn->query("UPDATE stok SET jumlah_tersedia = jumlah_tersedia + " . (float)$item['jumlah'] . " WHERE id_stok=" . (int)$item['id_stok']);
    }

    echo json_encode(["success" => true, "id_barang_masuk" => $id_barang_masuk, "kode_transaksi" => $kode_transaksi]);
}

// ===========================================
// FUNGSI KELUHAN (KASIR & PELAYAN)
// ===========================================
function getKeluhan($conn) {
    $result = $conn->query("SELECT * FROM keluhan ORDER BY waktu_keluhan DESC");
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function tambahKeluhan($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_user = $_SESSION['id_user'];
    $kode_keluhan = 'KLH-' . date('YmdHis');

    $stmt = $conn->prepare("INSERT INTO keluhan (kode_keluhan, nama_pelanggan, isi_keluhan, id_user) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $kode_keluhan, $input['nama_pelanggan'], $input['isi_keluhan'], $id_user);
    $stmt->execute();
    echo json_encode(["success" => true, "kode_keluhan" => $kode_keluhan]);
}

// Untuk ADMIN: hanya keluhan yang statusnya sudah ditindaklanjuti/dikonfirmasi oleh kasir (bukan 'baru')
function getKeluhanTerkonfirmasi($conn) {
    $sql = "SELECT k.*, u.nama AS nama_pencatat FROM keluhan k
            LEFT JOIN users u ON k.id_user = u.id_user
            WHERE k.status IN ('diproses','selesai')
            ORDER BY k.waktu_keluhan DESC";
    $result = $conn->query($sql);
    $data = [];
    while ($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

function updateKeluhan($conn) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id_keluhan = (int)$input['id_keluhan'];
    $status = $input['status'];
    $tindak_lanjut = $input['tindak_lanjut'] ?? '';

    if ($status === 'selesai') {
        $stmt = $conn->prepare("UPDATE keluhan SET status=?, tindak_lanjut=?, waktu_penyelesaian=NOW() WHERE id_keluhan=?");
    } else {
        $stmt = $conn->prepare("UPDATE keluhan SET status=?, tindak_lanjut=? WHERE id_keluhan=?");
    }
    $stmt->bind_param("ssi", $status, $tindak_lanjut, $id_keluhan);
    $stmt->execute();
    echo json_encode(["success" => true]);
}
?>