<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php'; // Koneksi & setup database ada di sini

// ================================================================
// BAGIAN 1 — BACA PENGATURAN TOKO
// ================================================================
$setting      = [];
$q_set        = $koneksi->query("SELECT kunci, nilai FROM pengaturan");
while ($s = $q_set->fetch_assoc()) $setting[$s['kunci']] = $s['nilai'];

$jam_buka    = $setting['jam_buka']   ?? '08:00';
$jam_tutup   = $setting['jam_tutup']  ?? '21:00';
$nama_toko   = $setting['nama_toko']  ?? 'Toko Sedjati Elektronik';
$alamat_toko = $setting['alamat_toko'] ?? '';

// Status OPEN / CLOSED berdasarkan jam sekarang
$jam_skrg  = (int) date('H') * 60 + (int) date('i');
$buka_mnt  = (int) explode(':', $jam_buka)[0]  * 60 + (int) explode(':', $jam_buka)[1];
$tutup_mnt = (int) explode(':', $jam_tutup)[0] * 60 + (int) explode(':', $jam_tutup)[1];
$toko_buka = ($jam_skrg >= $buka_mnt && $jam_skrg < $tutup_mnt);


// ================================================================
// BAGIAN 2 — PROSES SEMUA FORM & AKSI
// ================================================================
$toast = "";

// --- Login ---
if (isset($_POST['login'])) {
    $u = $koneksi->real_escape_string($_POST['username']);
    $p = $koneksi->real_escape_string($_POST['password']);
    $q = $koneksi->query("SELECT * FROM users WHERE username='$u' AND password='$p'");
    if ($q->num_rows > 0) {
        $data = $q->fetch_assoc();
        $_SESSION['role']     = $data['role'];
        $_SESSION['username'] = $data['username'];
        header("Location: index.php"); exit;
    } else {
        $toast = "error|Username atau password salah!";
    }
}

// --- Logout ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php"); exit;
}

// --- Catat Penjualan Multi-Item ---
if (isset($_POST['simpan_penjualan']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $deskripsi = $koneksi->real_escape_string(trim($_POST['deskripsi'] ?? ''));
    $kode_arr  = $_POST['item_kode']  ?? [];
    $qty_arr   = $_POST['item_qty']   ?? [];
    $no_nota   = buatNomorNota($koneksi, 'keluar');
    $tgl_now   = date('Y-m-d H:i:s');

    if (count($kode_arr) == 0) {
        $toast = "error|Keranjang masih kosong. Tambah barang dulu!";
    } else {
        $total_nota = 0; $jml_item = 0; $ada_tipis = false;
        $stmt = $koneksi->prepare("INSERT INTO penjualan (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal) VALUES (?,?,?,?,?,'keluar',?)");

        foreach ($kode_arr as $i => $kode) {
            $kode = $koneksi->real_escape_string($kode);
            $qty  = (int)($qty_arr[$i] ?? 1);
            if ($qty <= 0 || $kode == '') continue;

            $brg = $koneksi->query("SELECT nama, harga, stok FROM barang WHERE kode='$kode'")->fetch_assoc();
            if (!$brg) continue;

            $total_item  = $brg['harga'] * $qty;
            $nama_barang = $brg['nama'];
            $total_nota += $total_item;
            $jml_item++;
            if ($brg['stok'] < $qty) $ada_tipis = true;

            $koneksi->query("UPDATE barang SET stok = stok - $qty WHERE kode='$kode'");
            $stmt->bind_param("sssiss", $no_nota, $kode, $nama_barang, $qty, $total_item, $tgl_now);
            $stmt->execute();
        }
        $stmt->close();

        // Simpan header nota
        $user = $_SESSION['username'];
        $koneksi->query("INSERT INTO nota (no_nota, tanggal, deskripsi, total_nota, jml_item, dibuat_oleh)
                         VALUES ('$no_nota', '$tgl_now', '$deskripsi', $total_nota, $jml_item, '$user')");

        if ($ada_tipis)
            $toast = "success|Nota $no_nota ($jml_item item) disimpan. Beberapa stok hampir habis!";
        else
            $toast = "success|Nota $no_nota berhasil disimpan — $jml_item item, total Rp " . number_format($total_nota, 0, ',', '.');
    }
}

// --- Catat Barang Masuk ---
if (isset($_POST['simpan_masuk']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $kode       = $koneksi->real_escape_string($_POST['kode_barang']);
    $qty        = (int)$_POST['qty'];
    $vendor     = $koneksi->real_escape_string($_POST['vendor']);
    $harga_beli = (int)$_POST['harga_beli'];
    $total_beli = $qty * $harga_beli;
    $no_nota    = buatNomorNota($koneksi, 'masuk');

    $brg_nama    = $koneksi->query("SELECT nama FROM barang WHERE kode='$kode'")->fetch_assoc();
    $nama_barang = $brg_nama ? $koneksi->real_escape_string($brg_nama['nama']) : $kode;

    $koneksi->query("UPDATE barang SET stok = stok + $qty WHERE kode='$kode'");
    $koneksi->query("INSERT INTO penjualan (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal, vendor, harga_beli)
                     VALUES ('$no_nota', '$kode', '$nama_barang', $qty, $total_beli, 'masuk', NOW(), '$vendor', $harga_beli)");

    $toast = "success|$no_nota — Stok $nama_barang bertambah $qty unit dari $vendor!";
}

// --- Tambah Barang ---
if (isset($_POST['tambah_barang']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $kode     = $koneksi->real_escape_string($_POST['kode']);
    $nama     = $koneksi->real_escape_string($_POST['nama']);
    $kategori = $koneksi->real_escape_string($_POST['kategori']);
    $harga    = (int)$_POST['harga'];
    $stok     = (int)$_POST['stok'];
    $min      = (int)$_POST['min_stok'];

    $cek = $koneksi->query("SELECT kode FROM barang WHERE kode='$kode'");
    if ($cek->num_rows > 0) {
        $toast = "error|Kode $kode sudah ada!";
    } else {
        $koneksi->query("INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif)
                         VALUES ('$kode', '$nama', '$kategori', $harga, $stok, $min, 1)");
        $toast = "success|Barang \"$nama\" berhasil ditambahkan ke katalog!";
    }
}

// --- Nonaktifkan / Aktifkan Barang ---
if (isset($_GET['nonaktif']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $kode = $koneksi->real_escape_string($_GET['nonaktif']);
    $koneksi->query("UPDATE barang SET aktif=0 WHERE kode='$kode'");
    header("Location: index.php?view=stok&toast=nonaktif"); exit;
}
if (isset($_GET['aktifkan']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    $kode = $koneksi->real_escape_string($_GET['aktifkan']);
    $koneksi->query("UPDATE barang SET aktif=1 WHERE kode='$kode'");
    header("Location: index.php?view=stok&toast=aktif"); exit;
}

// --- Simpan Pengaturan ---
if (isset($_POST['simpan_setting']) && isset($_SESSION['role']) && $_SESSION['role'] == 'owner') {
    $fields = ['jam_buka', 'jam_tutup', 'nama_toko', 'alamat_toko'];
    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            $val = $koneksi->real_escape_string($_POST[$f]);
            $koneksi->query("INSERT INTO pengaturan (kunci, nilai) VALUES ('$f', '$val')
                             ON DUPLICATE KEY UPDATE nilai='$val'");
        }
    }
    header("Location: index.php?view=pengaturan&toast=setting"); exit;
}

// Toast dari redirect
if (isset($_GET['toast'])) {
    $map = [
        'nonaktif' => "success|Barang dinonaktifkan. Riwayat tetap tersimpan.",
        'aktif'    => "success|Barang berhasil diaktifkan kembali!",
        'setting'  => "success|Pengaturan toko berhasil disimpan!",
    ];
    $toast = $map[$_GET['toast']] ?? "";
}


// ================================================================
// BAGIAN 3 — TENTUKAN HALAMAN & ROLE
// ================================================================
$view     = isset($_GET['view']) ? $_GET['view'] : 'dashboard';
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] == 'admin';

// Batasi akses antar role
if (isset($_SESSION['role'])) {
    $only_owner = ['laporan', 'history', 'pengaturan'];
    $only_admin = ['kasir', 'stok', 'inbound'];
    if ($_SESSION['role'] == 'admin'  && in_array($view, $only_owner)) $view = 'dashboard';
    if ($_SESSION['role'] == 'owner'  && in_array($view, $only_admin)) $view = 'dashboard';
}

// Harga & nama barang aktif untuk JS kalkulasi
$harga_js = []; $nama_js = []; $stok_js = [];
$q_js = $koneksi->query("SELECT kode, nama, harga, stok, min_stok FROM barang WHERE aktif=1");
while ($r = $q_js->fetch_assoc()) {
    $harga_js[$r['kode']] = $r['harga'];
    $nama_js[$r['kode']]  = $r['nama'];
    $stok_js[$r['kode']]  = ['stok' => $r['stok'], 'min' => $r['min_stok']];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= htmlspecialchars($nama_toko) ?> — Sistem POS</title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet"/>
    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
    /* ============================================================
       DESIGN SYSTEM — Toko Sedjati Elektronik
       Warna: Slate (sidebar/header) + Amber (aksen) + White (surface)
    ============================================================ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
        /* Slate */
        --slate-900: #0F172A;
        --slate-800: #1E293B;
        --slate-700: #334155;
        --slate-600: #475569;
        --slate-500: #64748B;
        --slate-400: #94A3B8;
        --slate-300: #CBD5E1;
        --slate-200: #E2E8F0;
        --slate-100: #F1F5F9;
        --slate-50:  #F8FAFC;
        /* Amber */
        --amber-600: #D97706;
        --amber-500: #F59E0B;
        --amber-400: #FBC02D;
        --amber-100: #FEF3C7;
        --amber-50:  #FFFBEB;
        /* Emerald */
        --emerald-700: #047857;
        --emerald-500: #10B981;
        --emerald-100: #D1FAE5;
        --emerald-50:  #ECFDF5;
        /* Red */
        --red-800:  #991B1B;
        --red-600:  #DC2626;
        --red-300:  #FCA5A5;
        --red-100:  #FEE2E2;
        --red-50:   #FEF2F2;
        /* Sky */
        --sky-700:  #0369A1;
        --sky-100:  #E0F2FE;
        --sky-50:   #F0F9FF;
        /* Surfaces */
        --bg-body:    #F8FAFC;
        --bg-card:    #FFFFFF;
        --bg-sidebar: #0F172A;
        /* Fonts */
        --font-ui:   'Plus Jakarta Sans', system-ui, sans-serif;
        --font-mono: 'JetBrains Mono', 'Courier New', monospace;
    }

    html { font-size: 14px; }
    body {
        font-family: var(--font-ui);
        background:  var(--bg-body);
        color:       var(--slate-900);
        line-height: 1.5;
        min-height:  100vh;
    }

    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
        vertical-align: middle;
        line-height: 1;
        font-size: 20px;
    }

    /* ---- SIDEBAR ---- */
    .sidebar {
        position:   fixed;
        left: 0; top: 0;
        width:      256px;
        height:     100vh;
        background: var(--slate-900);
        display:    flex;
        flex-direction: column;
        z-index:    100;
        overflow-y: auto;
    }

    .sidebar-logo {
        padding:     20px 20px 16px;
        border-bottom: 1px solid var(--slate-700);
    }

    .sidebar-logo-inner {
        display:     flex;
        align-items: center;
        gap:         10px;
    }

    .sidebar-logo-icon {
        width:           40px;
        height:          40px;
        background:      var(--amber-500);
        border-radius:   8px;
        display:         flex;
        align-items:     center;
        justify-content: center;
        font-size:       20px;
        flex-shrink:     0;
    }

    .sidebar-nama { font-size: 13px; font-weight: 800; color: #fff; line-height: 1.3; }
    .sidebar-sub  { font-size: 11px; color: var(--slate-400); margin-top: 2px; }

    .sidebar-nav { flex: 1; padding: 12px 10px; }

    .sidebar-label {
        font-size:      10px;
        font-weight:    700;
        letter-spacing: 1px;
        text-transform: uppercase;
        color:          var(--slate-500);
        padding:        12px 10px 6px;
    }

    .sidebar-item {
        display:         flex;
        align-items:     center;
        gap:             10px;
        padding:         10px 12px;
        border-radius:   8px;
        color:           var(--slate-400);
        text-decoration: none;
        font-size:       13px;
        font-weight:     600;
        transition:      all 0.15s;
        margin-bottom:   2px;
    }
    .sidebar-item:hover { background: var(--slate-800); color: #fff; }
    .sidebar-item.aktif { background: var(--slate-800); color: #fff; }
    .sidebar-item.aktif .nav-ikon { color: var(--amber-500); }
    .nav-ikon { font-size: 20px; flex-shrink: 0; }

    .sidebar-footer {
        padding:     12px 10px;
        border-top:  1px solid var(--slate-700);
    }

    .sidebar-user {
        padding:     10px 12px;
        font-size:   12px;
        color:       var(--slate-400);
        margin-bottom: 8px;
    }
    .sidebar-user strong { color: #fff; display: block; font-size: 13px; margin-bottom: 2px; }

    /* ---- MAIN CONTENT ---- */
    .main-wrap {
        margin-left: 256px;
        min-height:  100vh;
        display:     flex;
        flex-direction: column;
    }

    /* ---- TOP BAR ---- */
    .topbar {
        background:   #fff;
        border-bottom: 1px solid var(--slate-200);
        padding:      0 32px;
        height:       60px;
        display:      flex;
        align-items:  center;
        justify-content: space-between;
        gap:          16px;
        position:     sticky;
        top: 0;
        z-index: 50;
    }

    .topbar-kiri { display: flex; align-items: center; gap: 12px; }

    .topbar-judul {
        font-size:   18px;
        font-weight: 700;
        color:       var(--slate-900);
    }

    .badge-status {
        display:       inline-flex;
        align-items:   center;
        gap:           6px;
        padding:       4px 12px;
        border-radius: 999px;
        font-size:     12px;
        font-weight:   700;
        border:        1px solid;
    }

    .badge-open {
        background:   var(--emerald-50);
        border-color: var(--emerald-500);
        color:        var(--emerald-700);
    }

    .badge-closed {
        background:   var(--red-50);
        border-color: var(--red-300);
        color:        var(--red-600);
    }

    .pulsing-dot {
        width:        8px;
        height:       8px;
        border-radius: 50%;
        flex-shrink:  0;
    }
    .dot-green {
        background:    var(--emerald-500);
        animation:     pulse-green 1.5s infinite;
    }
    .dot-red { background: var(--red-600); }

    @keyframes pulse-green {
        0%, 100% { opacity: 1; transform: scale(1); }
        50%       { opacity: 0.6; transform: scale(1.3); }
    }

    .topbar-kanan { display: flex; align-items: center; gap: 10px; }

    .topbar-jam {
        display:       flex;
        align-items:   center;
        gap:           10px;
        background:    var(--slate-900);
        border:        1px solid var(--slate-700);
        border-radius: 8px;
        padding:       6px 14px;
    }

    .jam-angka {
        font-family:    var(--font-mono);
        font-size:      20px;
        font-weight:    700;
        color:          #fff;
        letter-spacing: 2px;
        line-height:    1;
    }

    .jam-detik {
        font-family: var(--font-mono);
        font-size:   14px;
        font-weight: 400;
        color:       var(--slate-400);
        line-height: 1;
    }

    .jam-divider {
        width:        1px;
        height:       28px;
        background:   var(--slate-700);
        flex-shrink:  0;
    }

    .jam-info {
        display:        flex;
        flex-direction: column;
        gap:            2px;
    }

    .jam-tanggal {
        font-size:   11px;
        font-weight: 600;
        color:       var(--slate-300);
        line-height: 1;
    }

    .jam-hari {
        font-size:  10px;
        color:      var(--slate-500);
        line-height: 1;
    }

    /* ---- PAGE CONTENT ---- */
    .page-content { flex: 1; padding: 28px 32px; }

    .page-header { margin-bottom: 24px; }
    .page-title  { font-size: 24px; font-weight: 800; color: var(--slate-900); }
    .page-sub    { font-size: 13px; color: var(--slate-500); margin-top: 4px; }

    /* ---- CARD ---- */
    .card {
        background:    #fff;
        border:        1px solid var(--slate-200);
        border-radius: 12px;
        padding:       24px;
        margin-bottom: 20px;
    }

    .card-header {
        display:        flex;
        justify-content: space-between;
        align-items:    center;
        margin-bottom:  20px;
        gap:            12px;
        flex-wrap:      wrap;
    }

    .card-title { font-size: 15px; font-weight: 700; color: var(--slate-900); }
    .card-sub   { font-size: 12px; color: var(--slate-500); margin-top: 2px; }

    /* ---- KPI GRID ---- */
    .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }

    .kpi-card {
        background:    #fff;
        border:        1px solid var(--slate-200);
        border-radius: 12px;
        padding:       20px;
    }

    .kpi-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--slate-500); margin-bottom: 10px; }

    .kpi-nilai { font-family: var(--font-mono); font-size: 22px; font-weight: 700; color: var(--slate-900); }

    .kpi-sub { font-size: 11px; color: var(--slate-400); margin-top: 6px; }

    .kpi-ikon {
        width:           40px;
        height:          40px;
        border-radius:   10px;
        display:         flex;
        align-items:     center;
        justify-content: center;
        margin-bottom:   12px;
    }

    /* ---- TABEL ---- */
    .tbl-wrap { overflow-x: auto; border-radius: 8px; border: 1px solid var(--slate-200); }

    .tbl {
        width:           100%;
        border-collapse: collapse;
        font-size:       13px;
    }

    .tbl thead tr { background: var(--slate-800); }

    .tbl th {
        padding:        10px 14px;
        text-align:     left;
        font-size:      11px;
        font-weight:    700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color:          var(--slate-300);
        white-space:    nowrap;
    }

    .tbl td { padding: 11px 14px; border-bottom: 1px solid var(--slate-100); }
    .tbl tbody tr:last-child td { border-bottom: none; }
    .tbl tbody tr:hover { background: var(--slate-50); }
    .tbl tfoot td { background: var(--slate-100); font-weight: 700; border-top: 2px solid var(--slate-200); }

    .tbl .col-r  { text-align: right; }
    .tbl .col-c  { text-align: center; }
    .tbl .mono   { font-family: var(--font-mono); font-size: 13px; }

    /* ---- BADGE ---- */
    .bdg {
        display:       inline-flex;
        align-items:   center;
        gap:           4px;
        padding:       3px 9px;
        border-radius: 6px;
        font-size:     12px;
        font-weight:   700;
        border:        1px solid;
        white-space:   nowrap;
    }
    .bdg-green  { background: var(--emerald-50);  color: var(--emerald-700); border-color: var(--emerald-500); }
    .bdg-red    { background: var(--red-50);       color: var(--red-600);     border-color: var(--red-300); }
    .bdg-amber  { background: var(--amber-50);     color: var(--amber-600);   border-color: var(--amber-500); }
    .bdg-sky    { background: var(--sky-50);       color: var(--sky-700);     border-color: #7dd3fc; }
    .bdg-slate  { background: var(--slate-100);    color: var(--slate-600);   border-color: var(--slate-300); }

    /* ---- FORM ---- */
    .form-label { display: block; font-size: 12px; font-weight: 700; color: var(--slate-700); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.3px; }

    .form-input, .form-select {
        width:         100%;
        height:        42px;
        padding:       0 12px;
        border:        1px solid var(--slate-300);
        border-radius: 8px;
        background:    #fff;
        color:         var(--slate-900);
        font-size:     14px;
        font-family:   var(--font-ui);
        transition:    border-color 0.15s, box-shadow 0.15s;
    }
    .form-input:focus, .form-select:focus {
        outline:      none;
        border-color: var(--amber-500);
        box-shadow:   0 0 0 3px rgba(245,158,11,0.15);
    }
    .form-group { margin-bottom: 16px; }
    .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .form-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; }

    /* ---- TOMBOL ---- */
    .btn {
        display:         inline-flex;
        align-items:     center;
        justify-content: center;
        gap:             6px;
        padding:         10px 18px;
        border-radius:   8px;
        font-size:       13px;
        font-weight:     700;
        font-family:     var(--font-ui);
        cursor:          pointer;
        border:          1px solid transparent;
        text-decoration: none;
        transition:      all 0.15s;
        white-space:     nowrap;
    }
    .btn-amber  { background: var(--amber-500); color: #fff; border-color: var(--amber-600); }
    .btn-amber:hover  { background: var(--amber-600); }
    .btn-slate  { background: var(--slate-800); color: #fff; border-color: var(--slate-700); }
    .btn-slate:hover  { background: var(--slate-700); }
    .btn-green  { background: var(--emerald-500); color: #fff; border-color: var(--emerald-700); }
    .btn-green:hover  { background: var(--emerald-700); }
    .btn-red    { background: var(--red-600); color: #fff; border-color: var(--red-800); }
    .btn-red:hover    { background: var(--red-800); }
    .btn-ghost  { background: transparent; color: var(--slate-600); border-color: var(--slate-300); }
    .btn-ghost:hover  { background: var(--slate-100); }
    .btn-block  { width: 100%; }
    .btn-sm     { padding: 6px 12px; font-size: 12px; }
    .btn-lg     { padding: 13px 22px; font-size: 15px; }

    /* ---- KOTAK TOTAL ---- */
    .total-box {
        background:    var(--amber-50);
        border:        2px solid var(--amber-500);
        border-radius: 10px;
        padding:       16px 20px;
        margin-bottom: 16px;
    }
    .total-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--amber-600); }
    .total-nilai { font-family: var(--font-mono); font-size: 32px; font-weight: 700; color: var(--slate-900); margin-top: 4px; }
    .total-info  { font-size: 11px; color: var(--slate-500); margin-top: 4px; }

    /* ---- SEARCH & FILTER BAR ---- */
    .filter-bar {
        display:     flex;
        gap:         8px;
        align-items: center;
        margin-bottom: 16px;
        flex-wrap:   wrap;
    }

    .search-input {
        flex:          1;
        min-width:     200px;
        height:        38px;
        padding:       0 12px 0 36px;
        border:        1px solid var(--slate-300);
        border-radius: 8px;
        font-size:     13px;
        font-family:   var(--font-ui);
        color:         var(--slate-900);
        background:    #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2394A3B8' stroke-width='2.5'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cpath d='m21 21-4.35-4.35'/%3E%3C/svg%3E") no-repeat 10px center;
        transition:    border-color 0.15s;
    }
    .search-input:focus { outline: none; border-color: var(--amber-500); box-shadow: 0 0 0 3px rgba(245,158,11,0.15); }

    .filter-tabs { display: flex; gap: 4px; }
    .filter-tab {
        padding:       6px 14px;
        border-radius: 20px;
        border:        1px solid var(--slate-300);
        background:    #fff;
        color:         var(--slate-600);
        font-size:     12px;
        font-weight:   700;
        cursor:        pointer;
        transition:    all 0.15s;
    }
    .filter-tab:hover   { background: var(--slate-100); }
    .filter-tab.on      { background: var(--slate-800); color: #fff; border-color: var(--slate-800); }

    /* ---- DATE QUICK FILTER ---- */
    .date-filter-bar {
        display:     flex;
        gap:         6px;
        align-items: center;
        margin-bottom: 16px;
        flex-wrap:   wrap;
        background:  var(--slate-50);
        border:      1px solid var(--slate-200);
        border-radius: 10px;
        padding:     10px 14px;
    }
    .date-filter-bar label { font-size: 12px; font-weight: 700; color: var(--slate-500); margin-right: 4px; }
    .date-btn {
        padding:       5px 12px;
        border-radius: 6px;
        border:        1px solid var(--slate-300);
        background:    #fff;
        color:         var(--slate-700);
        font-size:     12px;
        font-weight:   600;
        cursor:        pointer;
        transition:    all 0.15s;
    }
    .date-btn:hover { background: var(--slate-100); }
    .date-btn.on    { background: var(--amber-500); color: #fff; border-color: var(--amber-600); }

    /* ---- TOAST ---- */
    .toast-wrap {
        position:      fixed;
        top:           20px;
        right:         20px;
        z-index:       9999;
        max-width:     400px;
        background:    #fff;
        border:        1px solid var(--slate-200);
        border-radius: 12px;
        padding:       16px 18px;
        display:       flex;
        align-items:   flex-start;
        gap:           12px;
        box-shadow:    0 8px 32px rgba(0,0,0,0.12);
    }
    .toast-icon { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .toast-ok   { border-left: 4px solid var(--emerald-500); }
    .toast-ok .toast-icon { background: var(--emerald-100); color: var(--emerald-700); }
    .toast-err  { border-left: 4px solid var(--red-600); }
    .toast-err .toast-icon { background: var(--red-100); color: var(--red-600); }
    .toast-title { font-size: 13px; font-weight: 700; color: var(--slate-900); }
    .toast-msg   { font-size: 12px; color: var(--slate-500); margin-top: 2px; }
    .toast-close { background: none; border: none; cursor: pointer; color: var(--slate-400); font-size: 18px; line-height: 1; padding: 2px 4px; }

    /* ---- MODAL ---- */
    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center; padding: 20px; }
    .modal-overlay.show { display: flex; }
    .modal-box { background: #fff; border-radius: 16px; width: 100%; max-width: 540px; padding: 28px; box-shadow: 0 20px 60px rgba(0,0,0,0.2); max-height: 90vh; overflow-y: auto; }
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--slate-200); }
    .modal-title { font-size: 16px; font-weight: 800; color: var(--slate-900); }

    /* ---- LOGIN PAGE ---- */
    .login-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--slate-900); padding: 20px; }
    .login-card { background: #fff; border-radius: 16px; padding: 40px; width: 100%; max-width: 420px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
    .login-logo { text-align: center; margin-bottom: 28px; padding-bottom: 24px; border-bottom: 1px solid var(--slate-200); }
    .login-logo-icon { width: 64px; height: 64px; background: var(--amber-500); border-radius: 16px; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; font-size: 28px; }
    .login-title { font-size: 20px; font-weight: 800; color: var(--slate-900); }
    .login-sub   { font-size: 13px; color: var(--slate-500); margin-top: 4px; }

    /* ---- GRAFIK ---- */
    .chart-wrap { position: relative; height: 260px; }

    /* ---- GRID LAYOUT ---- */
    .col-2 { display: grid; grid-template-columns: 360px 1fr; gap: 20px; align-items: start; }
    .col-2-eq { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

    /* ============================================================
       HALAMAN CETAK — semua yang di dalam .print-only
       hanya tampil saat window.print()
    ============================================================ */
    .print-only { display: none; }

    @media print {
        .sidebar, .topbar, .toast-wrap, .modal-overlay,
        .btn, .filter-bar, .date-filter-bar, .filter-tabs,
        .no-print { display: none !important; }

        .main-wrap { margin-left: 0 !important; }
        .page-content { padding: 0 !important; }
        body { font-size: 11px; color: #000; background: #fff; }

        .print-only { display: block !important; }
        .print-section { page-break-after: always; padding: 20px; }
        .print-section:last-child { page-break-after: avoid; }

        .print-header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 14px; }
        .print-header h1 { font-size: 16px; font-weight: 700; }
        .print-header p  { font-size: 11px; }

        .print-tbl { width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 10px; }
        .print-tbl th { background: #1E293B; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; text-transform: uppercase; }
        .print-tbl td { padding: 5px 8px; border-bottom: 1px solid #ddd; }
        .print-tbl tfoot td { background: #f5f5f5; font-weight: 700; border-top: 2px solid #000; }
        .print-tbl .r { text-align: right; }
        .print-tbl .c { text-align: center; }
        .mono-print { font-family: 'Courier New', monospace; }

        .print-ttd { margin-top: 40px; display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
        .print-ttd-box { text-align: center; }
        .print-ttd-line { border-top: 1px solid #000; margin-top: 50px; padding-top: 6px; font-size: 11px; }

        .kpi-grid { grid-template-columns: repeat(2, 1fr) !important; }
        .col-2, .col-2-eq { grid-template-columns: 1fr !important; }
        .tbl { font-size: 11px; }
        .tbl th, .tbl td { padding: 6px 8px; }
        .card { border: 1px solid #ddd; border-radius: 0; padding: 14px; margin-bottom: 10px; }
    }

    /* ---- MISC ---- */
    .divider { border: none; border-top: 1px solid var(--slate-200); margin: 20px 0; }

    /* ============================================================
       AI INSIGHT PANEL
    ============================================================ */
    .ai-panel {
        background:    linear-gradient(135deg, #0a0f1e 0%, #0f1f35 50%, #0a1628 100%);
        border:        1px solid #1e3a5f;
        border-radius: 16px;
        padding:       24px;
        margin-bottom: 20px;
        position:      relative;
        overflow:      hidden;
    }

    /* Efek cahaya latar */
    .ai-panel::before {
        content:    '';
        position:   absolute;
        top:        -60px; left: -60px;
        width:      300px; height: 300px;
        background: radial-gradient(circle, rgba(99,179,237,0.06) 0%, transparent 70%);
        pointer-events: none;
    }

    .ai-panel-header {
        display:         flex;
        justify-content: space-between;
        align-items:     center;
        margin-bottom:   20px;
        padding-bottom:  16px;
        border-bottom:   1px solid rgba(255,255,255,0.08);
        flex-wrap:       wrap;
        gap:             10px;
    }

    .ai-badge-icon {
        width:           40px;
        height:          40px;
        background:      linear-gradient(135deg, #1d4ed8, #7c3aed);
        border-radius:   10px;
        display:         flex;
        align-items:     center;
        justify-content: center;
        font-size:       20px;
        color:           #fff;
        flex-shrink:     0;
        box-shadow:      0 0 16px rgba(99,102,241,0.4);
    }

    .ai-panel-title {
        font-size:   15px;
        font-weight: 800;
        color:       #e2e8f0;
        letter-spacing: 0.3px;
    }

    .ai-panel-sub {
        font-size:  11px;
        color:      #64748b;
        margin-top: 3px;
    }

    .ai-status-dot {
        width:        8px;
        height:       8px;
        border-radius: 50%;
        background:   #4ade80;
        display:      inline-block;
        animation:    pulse-green 1.5s infinite;
    }

    .ai-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .ai-card {
        background:    rgba(255,255,255,0.03);
        border:        1px solid;
        border-radius: 12px;
        padding:       18px;
    }

    .ai-card-red   { border-color: rgba(248,113,113,0.25); }
    .ai-card-amber { border-color: rgba(251,191,36,0.25);  }
    .ai-card-sky   { border-color: rgba(125,211,252,0.25); }

    .ai-card-label {
        display:        flex;
        align-items:    center;
        gap:            8px;
        font-size:      10px;
        font-weight:    800;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        color:          #94a3b8;
        margin-bottom:  10px;
    }

    .ai-label-dot {
        width:        8px;
        height:       8px;
        border-radius: 50%;
        flex-shrink:  0;
    }

    .ai-dot-red   { background: #f87171; box-shadow: 0 0 6px rgba(248,113,113,0.5); }
    .ai-dot-amber { background: #fbbf24; box-shadow: 0 0 6px rgba(251,191,36,0.5);  }
    .ai-dot-sky   { background: #7dd3fc; box-shadow: 0 0 6px rgba(125,211,252,0.5); }

    .ai-card-desc {
        font-size:     12px;
        color:         #64748b;
        line-height:   1.6;
        margin-bottom: 14px;
        font-style:    italic;
    }

    .ai-item-list { display: flex; flex-direction: column; gap: 10px; }

    .ai-item {
        display:        flex;
        justify-content: space-between;
        align-items:    flex-start;
        gap:            12px;
        background:     rgba(255,255,255,0.03);
        border:         1px solid rgba(255,255,255,0.06);
        border-radius:  8px;
        padding:        10px 12px;
    }

    .ai-item-left  { flex: 1; }
    .ai-item-nama  { font-size: 13px; font-weight: 700; color: #e2e8f0; line-height: 1.3; }
    .ai-item-meta  { display: flex; gap: 6px; margin-top: 5px; flex-wrap: wrap; }

    .ai-meta-tag {
        display:       inline-block;
        padding:       2px 8px;
        border-radius: 4px;
        font-size:     11px;
        font-weight:   600;
        background:    rgba(255,255,255,0.06);
        color:         #94a3b8;
        border:        1px solid rgba(255,255,255,0.08);
    }
    .ai-tag-red   { background: rgba(248,113,113,0.1); color: #fca5a5; border-color: rgba(248,113,113,0.2); }
    .ai-tag-amber { background: rgba(251,191,36,0.1);  color: #fcd34d; border-color: rgba(251,191,36,0.2);  }

    .ai-item-right   { text-align: right; white-space: nowrap; }
    .ai-stok-now     { font-size: 12px; color: #94a3b8; }
    .ai-stok-now strong { color: #e2e8f0; font-family: var(--font-mono); }
    .ai-stok-saran   { font-size: 11px; color: #4ade80; font-weight: 700; margin-top: 3px; }

    .ai-empty {
        font-size:  13px;
        color:      #4ade80;
        font-weight: 600;
        padding:    12px;
        text-align: center;
        background: rgba(74,222,128,0.05);
        border-radius: 8px;
        border: 1px solid rgba(74,222,128,0.15);
    }

    /* Push grid */
    .ai-push-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    .ai-push-item {
        background:    rgba(255,255,255,0.03);
        border:        1px solid rgba(255,255,255,0.07);
        border-radius: 8px;
        padding:       12px;
    }

    .ai-push-nama { font-size: 12px; font-weight: 700; color: #e2e8f0; line-height: 1.4; margin-bottom: 6px; }

    .ai-push-meta {
        display:         flex;
        justify-content: space-between;
        font-size:       11px;
        color:           #64748b;
        margin-bottom:   10px;
        flex-wrap:       wrap;
        gap:             4px;
    }

    .ai-push-bar-wrap { margin-bottom: 6px; }

    .ai-push-bar-bg {
        height:        6px;
        background:    rgba(255,255,255,0.08);
        border-radius: 999px;
        overflow:      hidden;
        margin-bottom: 4px;
    }

    .ai-push-bar-fill {
        height:        100%;
        background:    linear-gradient(90deg, #3b82f6, #7dd3fc);
        border-radius: 999px;
        transition:    width 0.5s ease;
        min-width:     4px;
    }

    .ai-push-bar-label { font-size: 10px; color: #64748b; }
    .ai-push-stok      { font-size: 11px; color: #64748b; }
    .ai-push-stok strong { color: #e2e8f0; font-family: var(--font-mono); }
    .text-mono { font-family: var(--font-mono); }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .text-muted { color: var(--slate-500); font-size: 12px; }
    .text-green { color: var(--emerald-700); }
    .text-red   { color: var(--red-600); }
    .text-amber { color: var(--amber-600); }
    .fw-bold { font-weight: 700; }
    .mb-0 { margin-bottom: 0; }
    .gap-row { display: flex; gap: 10px; align-items: center; }
    </style>
</head>
<body>

<?php
// ================================================================
// TOAST NOTIFIKASI
// ================================================================
if ($toast != ""):
    [$t_type, $t_msg] = explode("|", $toast, 2);
    $cls  = $t_type == 'success' ? 'toast-ok'  : 'toast-err';
    $ikon = $t_type == 'success' ? 'check_circle' : 'error';
    $jdl  = $t_type == 'success' ? 'Berhasil!'   : 'Perhatian!';
?>
<div id="toastWrap" class="toast-wrap <?= $cls ?>">
    <div class="toast-icon"><span class="material-symbols-outlined"><?= $ikon ?></span></div>
    <div style="flex:1">
        <div class="toast-title"><?= $jdl ?></div>
        <div class="toast-msg"><?= htmlspecialchars($t_msg) ?></div>
    </div>
    <button class="toast-close" onclick="document.getElementById('toastWrap').style.display='none'">✕</button>
</div>
<script>setTimeout(function(){ var t=document.getElementById('toastWrap'); if(t) t.style.display='none'; }, 5500);</script>
<?php endif; ?>


<?php if (!isset($_SESSION['role'])): ?>
<!-- ============================================================ -->
<!-- HALAMAN LOGIN                                                 -->
<!-- ============================================================ -->
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="login-logo-icon">⚡</div>
            <div class="login-title"><?= htmlspecialchars($nama_toko) ?></div>
            <div class="login-sub">Sistem Kasir &amp; Manajemen Inventaris</div>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" class="form-input"
                       placeholder="Masukkan username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input"
                       placeholder="Masukkan password" required autocomplete="current-password">
            </div>
            <button type="submit" name="login" class="btn btn-amber btn-block btn-lg" style="margin-top:8px;">
                <span class="material-symbols-outlined">login</span> Masuk ke Sistem
            </button>
        </form>
        <div style="margin-top:20px; padding:12px 14px; background:var(--slate-50); border:1px solid var(--slate-200); border-radius:8px; font-size:12px; color:var(--slate-500);">
            <strong style="color:var(--slate-700)">Info Login:</strong><br>
            Kasir &nbsp;: <span class="text-mono">karyawan</span> / kasir123<br>
            Pemilik: <span class="text-mono">bos</span> / bos123
        </div>
    </div>
</div>

<?php else: ?>
<!-- ============================================================ -->
<!-- LAYOUT UTAMA                                                  -->
<!-- ============================================================ -->

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-inner">
            <div class="sidebar-logo-icon">⚡</div>
            <div>
                <div class="sidebar-nama"><?= htmlspecialchars($nama_toko) ?></div>
                <div class="sidebar-sub"><?= $is_admin ? 'Terminal Kasir' : 'Panel Pemilik' ?></div>
            </div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($is_admin): ?>
        <div class="sidebar-label">Menu Kasir</div>
        <a href="?view=dashboard" class="sidebar-item <?= $view=='dashboard' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">point_of_sale</span> Catat Penjualan
        </a>
        <a href="?view=inbound" class="sidebar-item <?= $view=='inbound' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">move_to_inbox</span> Catat Barang Masuk
        </a>
        <a href="?view=stok" class="sidebar-item <?= $view=='stok' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">inventory_2</span> Stok &amp; Katalog
        </a>
        <?php else: ?>
        <div class="sidebar-label">Menu Pemilik</div>
        <a href="?view=dashboard" class="sidebar-item <?= $view=='dashboard' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">dashboard</span> Pantau Toko
        </a>
        <a href="?view=laporan" class="sidebar-item <?= $view=='laporan' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">account_balance_wallet</span> Laporan Keuangan
        </a>
        <a href="?view=history" class="sidebar-item <?= $view=='history' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">receipt_long</span> Riwayat Transaksi
        </a>
        <a href="?view=cetak" class="sidebar-item <?= $view=='cetak' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">print</span> Cetak Laporan
        </a>
        <a href="?view=pengaturan" class="sidebar-item <?= $view=='pengaturan' ? 'aktif' : '' ?>">
            <span class="material-symbols-outlined nav-ikon">settings</span> Pengaturan Toko
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <strong><?= $is_admin ? 'Karyawan (Kasir)' : 'Bambang Sedjati (Pemilik)' ?></strong>
            Shift Operasional
        </div>
        <a href="?logout=1" class="btn btn-ghost btn-block"
           onclick="return confirm('Yakin keluar dari sistem?')"
           style="color:var(--red-300); border-color:var(--slate-700);">
            <span class="material-symbols-outlined">logout</span> Keluar
        </a>
    </div>
</aside>

<!-- MAIN WRAP -->
<div class="main-wrap">

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="topbar-kiri">
            <div class="topbar-judul">
                <?php
                $titles = [
                    'dashboard' => $is_admin ? 'Catat Penjualan' : 'Pantau Toko',
                    'inbound'   => 'Catat Barang Masuk',
                    'stok'      => 'Stok & Katalog Barang',
                    'laporan'   => 'Laporan Keuangan',
                    'history'   => 'Riwayat Transaksi',
                    'cetak'     => 'Pusat Cetak Laporan',
                    'pengaturan'=> 'Pengaturan Toko',
                ];
                echo $titles[$view] ?? 'Dashboard';
                ?>
            </div>
            <?php if ($toko_buka): ?>
                <span class="badge-status badge-open">
                    <span class="pulsing-dot dot-green"></span>
                    OPEN <?= $jam_buka ?> – <?= $jam_tutup ?> WIB
                </span>
            <?php else: ?>
                <span class="badge-status badge-closed">
                    <span class="pulsing-dot dot-red"></span>
                    CLOSED — Buka Pkl. <?= $jam_buka ?> WIB
                </span>
            <?php endif; ?>
        </div>
        <div class="topbar-kanan">
            <div class="topbar-jam">
                <div style="display:flex; align-items:baseline; gap:3px;">
                    <span class="jam-angka" id="jamHM"><?= date('H:i') ?></span>
                    <span class="jam-detik" id="jamS">:<?= date('s') ?> WIB</span>
                </div>
                <div class="jam-divider"></div>
                <div class="jam-info">
                    <span class="jam-tanggal" id="jamTgl"><?= date('l, d M Y') ?></span>
                    <span class="jam-hari" id="jamHari"></span>
                </div>
            </div>
        </div>
    </div>

    <!-- PAGE CONTENT -->
    <div class="page-content">

<?php
// ==============================================================
// KASIR — Catat Penjualan
// ==============================================================
if ($is_admin && $view == 'dashboard'): ?>

<div class="col-2">

    <!-- FORM KASIR: Keranjang Multi-Item -->
    <div class="card mb-0">
        <div class="card-header" style="margin-bottom:16px">
            <div>
                <div class="card-title">Nota Penjualan Baru</div>
                <div class="card-sub">Tambah beberapa item sekaligus dalam satu nota</div>
            </div>
        </div>

        <!-- Input tambah item ke keranjang -->
        <div style="background:var(--slate-50); border:1px solid var(--slate-200); border-radius:10px; padding:16px; margin-bottom:16px;">
            <div class="form-group" style="margin-bottom:10px">
                <label class="form-label">Pilih Barang</label>
                <select id="pilih_barang" class="form-select" onchange="updateInfoBarang()">
                    <option value="">— Pilih Barang —</option>
                    <?php
                    $brg_jual = $koneksi->query("SELECT * FROM barang WHERE aktif=1 ORDER BY kategori, nama ASC");
                    $kat_prev = '';
                    while ($b = $brg_jual->fetch_assoc()) {
                        if ($b['kategori'] != $kat_prev) {
                            if ($kat_prev != '') echo "</optgroup>";
                            echo "<optgroup label='── " . htmlspecialchars($b['kategori']) . " ──'>";
                            $kat_prev = $b['kategori'];
                        }
                        $warn = $b['stok'] <= 0 ? ' ⚠ HABIS' : ($b['stok'] <= $b['min_stok'] ? ' ⚠ TIPIS' : '');
                        echo "<option value='{$b['kode']}' data-harga='{$b['harga']}' data-stok='{$b['stok']}' data-min='{$b['min_stok']}'>{$b['nama']} · Rp " . number_format($b['harga'],0,',','.') . " (Sisa: {$b['stok']}){$warn}</option>";
                    }
                    if ($kat_prev != '') echo "</optgroup>";
                    ?>
                </select>
            </div>
            <div style="display:flex; gap:10px; align-items:flex-end;">
                <div style="flex:1">
                    <label class="form-label">Jumlah (Unit)</label>
                    <input type="number" id="input_qty" value="1" min="1" class="form-input"
                           style="font-size:18px; font-weight:700; height:46px; font-family:var(--font-mono);">
                </div>
                <button type="button" onclick="tambahKeKeranjang()" class="btn btn-slate" style="height:46px; padding:0 20px; white-space:nowrap;">
                    <span class="material-symbols-outlined">add_shopping_cart</span> Tambah
                </button>
            </div>
            <div id="info_barang" style="margin-top:8px; font-size:12px; color:var(--slate-500);"></div>
        </div>

        <!-- Keranjang belanja -->
        <div id="keranjang_wrap">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:var(--slate-500);">
                    Keranjang <span id="jml_item_badge" class="bdg bdg-amber" style="margin-left:4px; font-size:11px;">0 item</span>
                </div>
                <button type="button" onclick="kosongkanKeranjang()" class="btn btn-ghost btn-sm" style="color:var(--red-600);">
                    <span class="material-symbols-outlined" style="font-size:16px">delete_sweep</span> Kosongkan
                </button>
            </div>

            <div id="keranjang_kosong" style="text-align:center; padding:20px; color:var(--slate-400); font-size:13px; background:var(--slate-50); border-radius:8px; border:1px dashed var(--slate-300);">
                Belum ada barang. Pilih barang di atas lalu klik Tambah.
            </div>

            <div id="keranjang_tbl_wrap" style="display:none;">
                <div style="border:1px solid var(--slate-200); border-radius:8px; overflow:hidden; margin-bottom:12px;">
                    <table class="tbl" id="keranjang_tbl">
                        <thead>
                            <tr>
                                <th>Nama Barang</th>
                                <th class="col-c">Qty</th>
                                <th class="col-r">Subtotal</th>
                                <th class="col-c">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="keranjang_tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Total & submit form -->
        <form method="POST" id="form_nota">
            <div id="hidden_items"></div>

            <div class="form-group">
                <label class="form-label">Deskripsi / Catatan Nota <span style="font-weight:400; text-transform:none; color:var(--slate-400)">(opsional)</span></label>
                <input type="text" name="deskripsi" class="form-input"
                       placeholder="Contoh: Pasang lampu kamar, Renovasi teras...">
            </div>

            <div class="total-box">
                <div class="total-label">Total Pembayaran</div>
                <div class="total-nilai" id="grand_total">Rp 0</div>
                <div class="total-info" id="total_info"></div>
            </div>

            <button type="submit" name="simpan_penjualan" id="btn_simpan"
                    class="btn btn-amber btn-block btn-lg" disabled style="opacity:0.5">
                <span class="material-symbols-outlined">receipt</span> Simpan Nota Penjualan
            </button>
        </form>
    </div>

    <!-- Tabel Stok Saat Ini -->
    <div class="card mb-0">
        <div class="card-header">
            <div>
                <div class="card-title">Stok Barang Saat Ini</div>
                <div class="card-sub">Klik nama barang untuk langsung ditambah ke keranjang</div>
            </div>
        </div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th class="col-r">Harga Jual</th>
                        <th class="col-c">Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $brg_stok = $koneksi->query("SELECT * FROM barang WHERE aktif=1 ORDER BY kategori, nama ASC");
                    while ($row = $brg_stok->fetch_assoc()):
                        $kritis = $row['stok'] <= $row['min_stok'];
                        $habis  = $row['stok'] <= 0;
                    ?>
                    <tr style="cursor:pointer" onclick="pilihDariTabel('<?= $row['kode'] ?>')"
                        title="Klik untuk pilih barang ini">
                        <td class="fw-bold"><?= htmlspecialchars($row['nama']) ?></td>
                        <td><span class="bdg bdg-sky" style="font-size:11px"><?= htmlspecialchars($row['kategori']) ?></span></td>
                        <td class="col-r mono">Rp <?= number_format($row['harga'],0,',','.') ?></td>
                        <td class="col-c">
                            <?php if ($habis): ?>
                                <span class="bdg bdg-slate">0 — Habis</span>
                            <?php elseif ($kritis): ?>
                                <span class="bdg bdg-red">⚠ <?= $row['stok'] ?> unit</span>
                            <?php else: ?>
                                <span class="bdg bdg-green"><?= $row['stok'] ?> unit</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
var hargas  = <?= json_encode($harga_js) ?>;
var stokMap = <?= json_encode($stok_js) ?>;
var keranjang = []; // array of {kode, nama, harga, qty}

function updateInfoBarang() {
    var sel  = document.getElementById('pilih_barang');
    var info = document.getElementById('info_barang');
    var opt  = sel.options[sel.selectedIndex];
    if (!sel.value) { info.textContent = ''; return; }
    var stok = parseInt(opt.getAttribute('data-stok'));
    var min  = parseInt(opt.getAttribute('data-min'));
    if (stok <= 0)
        info.innerHTML = '<span style="color:var(--red-600)">⚠ Stok habis — tetap bisa dicatat.</span>';
    else if (stok <= min)
        info.innerHTML = '<span style="color:var(--amber-600)">⚠ Sisa stok tipis: ' + stok + ' unit.</span>';
    else
        info.textContent = 'Stok tersedia: ' + stok + ' unit';
}

function tambahKeKeranjang() {
    var sel  = document.getElementById('pilih_barang');
    var qty  = parseInt(document.getElementById('input_qty').value) || 1;
    var kode = sel.value;
    if (!kode) { alert('Pilih barang dulu!'); return; }

    var opt   = sel.options[sel.selectedIndex];
    var nama  = opt.text.split(' · ')[0].trim();
    var harga = hargas[kode] || 0;

    // Kalau sudah ada di keranjang, tambah qty-nya
    var idx = keranjang.findIndex(function(x){ return x.kode === kode; });
    if (idx >= 0) {
        keranjang[idx].qty += qty;
    } else {
        keranjang.push({ kode: kode, nama: nama, harga: harga, qty: qty });
    }

    // Reset input
    document.getElementById('pilih_barang').value = '';
    document.getElementById('input_qty').value = 1;
    document.getElementById('info_barang').textContent = '';

    renderKeranjang();
}

function hapusDariKeranjang(idx) {
    keranjang.splice(idx, 1);
    renderKeranjang();
}

function ubahQty(idx, val) {
    keranjang[idx].qty = Math.max(1, parseInt(val) || 1);
    renderKeranjang();
}

function kosongkanKeranjang() {
    if (keranjang.length === 0) return;
    if (!confirm('Kosongkan seluruh keranjang?')) return;
    keranjang = [];
    renderKeranjang();
}

function pilihDariTabel(kode) {
    var sel = document.getElementById('pilih_barang');
    sel.value = kode;
    updateInfoBarang();
    sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    document.getElementById('input_qty').focus();
}

function renderKeranjang() {
    var tbody   = document.getElementById('keranjang_tbody');
    var kosong  = document.getElementById('keranjang_kosong');
    var tblWrap = document.getElementById('keranjang_tbl_wrap');
    var hidden  = document.getElementById('hidden_items');
    var btnSave = document.getElementById('btn_simpan');
    var badge   = document.getElementById('jml_item_badge');
    var gtEl    = document.getElementById('grand_total');
    var infoEl  = document.getElementById('total_info');

    tbody.innerHTML  = '';
    hidden.innerHTML = '';

    if (keranjang.length === 0) {
        kosong.style.display  = 'block';
        tblWrap.style.display = 'none';
        btnSave.disabled = true;
        btnSave.style.opacity = '0.5';
        badge.textContent = '0 item';
        gtEl.textContent  = 'Rp 0';
        infoEl.textContent = '';
        return;
    }

    kosong.style.display  = 'none';
    tblWrap.style.display = 'block';
    btnSave.disabled = false;
    btnSave.style.opacity = '1';
    badge.textContent = keranjang.length + ' item';

    var grandTotal = 0;
    keranjang.forEach(function(item, i) {
        var sub = item.harga * item.qty;
        grandTotal += sub;

        // Baris tabel
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td><div class="fw-bold" style="font-size:13px">' + item.nama + '</div>' +
            '<div style="font-size:11px;color:var(--slate-400)">Rp ' + item.harga.toLocaleString('id-ID') + ' / unit</div></td>' +
            '<td class="col-c"><input type="number" value="' + item.qty + '" min="1" ' +
            'style="width:60px;text-align:center;border:1px solid var(--slate-300);border-radius:6px;padding:4px;font-family:var(--font-mono);font-weight:700;" ' +
            'onchange="ubahQty(' + i + ', this.value)"></td>' +
            '<td class="col-r mono fw-bold">Rp ' + sub.toLocaleString('id-ID') + '</td>' +
            '<td class="col-c"><button type="button" onclick="hapusDariKeranjang(' + i + ')" ' +
            'class="btn btn-ghost btn-sm" style="padding:4px 8px;color:var(--red-600);">' +
            '<span class="material-symbols-outlined" style="font-size:16px">close</span></button></td>';
        tbody.appendChild(tr);

        // Hidden input untuk form submit
        var h1 = document.createElement('input');
        h1.type = 'hidden'; h1.name = 'item_kode[]'; h1.value = item.kode;
        var h2 = document.createElement('input');
        h2.type = 'hidden'; h2.name = 'item_qty[]';  h2.value = item.qty;
        hidden.appendChild(h1);
        hidden.appendChild(h2);
    });

    gtEl.textContent  = 'Rp ' + grandTotal.toLocaleString('id-ID');
    infoEl.textContent = keranjang.length + ' jenis barang';
}

// Kosongkan keranjang setelah form berhasil disubmit (page reload)
window.addEventListener('load', function() { renderKeranjang(); });
</script>

<?php
// ==============================================================
// KASIR — Catat Barang Masuk
// ==============================================================
elseif ($is_admin && $view == 'inbound'): ?>

<div class="col-2">

    <!-- Form Barang Masuk -->
    <div class="card mb-0">
        <div class="card-header" style="margin-bottom:16px">
            <div>
                <div class="card-title">Nota Barang Masuk</div>
                <div class="card-sub">Catat berdasarkan nota fisik dari supplier</div>
            </div>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Barang yang Datang</label>
                <select name="kode_barang" class="form-select" required>
                    <option value="">— Pilih Barang —</option>
                    <?php
                    $brg_masuk = $koneksi->query("SELECT * FROM barang ORDER BY kategori, nama ASC");
                    $kp = '';
                    while ($b = $brg_masuk->fetch_assoc()) {
                        if ($b['kategori'] != $kp) {
                            if ($kp != '') echo "</optgroup>";
                            echo "<optgroup label='── " . htmlspecialchars($b['kategori']) . " ──'>";
                            $kp = $b['kategori'];
                        }
                        $st = $b['aktif'] ? '' : ' [Nonaktif]';
                        echo "<option value='{$b['kode']}'>{$b['nama']} (Stok: {$b['stok']}){$st}</option>";
                    }
                    if ($kp != '') echo "</optgroup>";
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Vendor / PT Supplier</label>
                <input type="text" name="vendor" class="form-input" placeholder="Contoh: PT. Philips Jaya Abadi" required>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Jumlah Masuk (Unit)</label>
                    <input type="number" name="qty" value="1" min="1" class="form-input"
                           style="font-size:20px; font-weight:700; height:50px; font-family:var(--font-mono);" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga Beli / Pcs (Rp)</label>
                    <input type="number" name="harga_beli" placeholder="0" min="0" class="form-input" required>
                </div>
            </div>
            <button type="submit" name="simpan_masuk" class="btn btn-green btn-block btn-lg" style="margin-top:4px;">
                <span class="material-symbols-outlined">move_to_inbox</span> Simpan Nota Masuk
            </button>
        </form>
    </div>

    <!-- Riwayat Nota Masuk -->
    <div class="card mb-0">
        <div class="card-header">
            <div>
                <div class="card-title">Riwayat Nota Masuk</div>
                <div class="card-sub">15 nota terakhir</div>
            </div>
        </div>
        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>No. Nota</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Vendor</th>
                        <th class="col-c">Qty</th>
                        <th class="col-r">Harga Beli/Pcs</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $rh = $koneksi->query("SELECT * FROM penjualan WHERE tipe_transaksi='masuk' ORDER BY tanggal DESC LIMIT 15");
                    if ($rh->num_rows > 0):
                        while ($row = $rh->fetch_assoc()):
                    ?>
                    <tr>
                        <td><span class="mono" style="color:var(--amber-600)"><?= htmlspecialchars($row['no_nota'] ?: '—') ?></span></td>
                        <td style="white-space:nowrap; font-size:12px; color:var(--slate-500)"><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                        <td>
                            <div class="fw-bold"><?= htmlspecialchars($row['nama_barang'] ?: $row['kode_barang']) ?></div>
                            <div style="font-size:11px; color:var(--slate-400)"><?= $row['kode_barang'] ?></div>
                        </td>
                        <td style="font-size:12px"><?= htmlspecialchars($row['vendor']) ?></td>
                        <td class="col-c"><span class="bdg bdg-green">+<?= $row['qty'] ?> unit</span></td>
                        <td class="col-r mono">Rp <?= number_format($row['harga_beli'],0,',','.') ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:30px; color:var(--slate-400)">Belum ada nota masuk.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php
// ==============================================================
// KASIR — Stok & Katalog Barang
// ==============================================================
elseif ($is_admin && $view == 'stok'): ?>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Katalog &amp; Inventaris Barang</div>
            <div class="card-sub">Nonaktifkan barang yang tidak dijual lagi — data riwayat tetap aman</div>
        </div>
        <button onclick="document.getElementById('modalTambah').classList.add('show')" class="btn btn-amber">
            <span class="material-symbols-outlined">add_box</span> Tambah Barang
        </button>
    </div>

    <div class="filter-bar">
        <input type="text" id="searchBarang" class="search-input"
               placeholder="Cari nama barang, kode, atau kategori..." oninput="cariBarang()">
        <div class="filter-tabs">
            <button id="tab-semua"    class="filter-tab on"  onclick="filterTab('semua')">Semua</button>
            <button id="tab-aktif"    class="filter-tab"     onclick="filterTab('aktif')">✔ Aktif</button>
            <button id="tab-nonaktif" class="filter-tab"     onclick="filterTab('nonaktif')">✖ Nonaktif</button>
            <button id="tab-kritis"   class="filter-tab"     onclick="filterTab('kritis')">⚠ Kritis</button>
        </div>
        <span id="infoHasil" style="font-size:12px; color:var(--slate-400); font-style:italic;"></span>
    </div>

    <div class="tbl-wrap" id="wrapTbl">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode SKU</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th class="col-c">Stok</th>
                    <th class="col-c">Min.</th>
                    <th class="col-c">Status</th>
                    <th class="col-r">Harga Jual</th>
                    <th class="col-c">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $brg_all = $koneksi->query("SELECT * FROM barang ORDER BY kategori, nama ASC");
                while ($row = $brg_all->fetch_assoc()):
                    $kritis  = $row['stok'] <= $row['min_stok'];
                    $habis   = $row['stok'] <= 0;
                    $aktif   = $row['aktif'] == 1;
                ?>
                <tr class="baris-brg" data-aktif="<?= $aktif?1:0 ?>" data-kritis="<?= $kritis?1:0 ?>">
                    <td><span class="mono" style="color:var(--amber-600); font-size:12px"><?= htmlspecialchars($row['kode']) ?></span></td>
                    <td class="fw-bold" style="<?= !$aktif ? 'color:var(--slate-400)' : '' ?>"><?= htmlspecialchars($row['nama']) ?></td>
                    <td><span class="bdg bdg-sky" style="font-size:11px"><?= htmlspecialchars($row['kategori']) ?></span></td>
                    <td class="col-c">
                        <span class="mono fw-bold <?= $habis ? 'text-muted' : ($kritis ? 'text-red' : '') ?>">
                            <?= $row['stok'] ?>
                        </span>
                    </td>
                    <td class="col-c" style="font-size:12px; color:var(--slate-400)">min. <?= $row['min_stok'] ?></td>
                    <td class="col-c">
                        <?php if (!$aktif):  ?>
                            <span class="bdg bdg-slate">Nonaktif</span>
                        <?php elseif ($habis): ?>
                            <span class="bdg bdg-red">Habis</span>
                        <?php elseif ($kritis): ?>
                            <span class="bdg bdg-red">⚠ Kritis</span>
                        <?php else: ?>
                            <span class="bdg bdg-green">✔ Aman</span>
                        <?php endif; ?>
                    </td>
                    <td class="col-r mono">Rp <?= number_format($row['harga'],0,',','.') ?></td>
                    <td class="col-c">
                        <?php if ($aktif): ?>
                            <a href="?nonaktif=<?= urlencode($row['kode']) ?>"
                               onclick="return confirm('Nonaktifkan <?= htmlspecialchars(addslashes($row['nama'])) ?>?')"
                               class="btn btn-ghost btn-sm">✖ Nonaktif</a>
                        <?php else: ?>
                            <a href="?aktifkan=<?= urlencode($row['kode']) ?>" class="btn btn-green btn-sm">✔ Aktifkan</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <div id="pesanKosong" style="display:none; text-align:center; padding:30px; color:var(--slate-400); font-size:14px;">
        Tidak ada barang yang cocok dengan filter ini.
    </div>
</div>

<!-- Modal Tambah Barang -->
<div id="modalTambah" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title">Tambah Barang ke Katalog</div>
            <button onclick="document.getElementById('modalTambah').classList.remove('show')" class="toast-close" style="font-size:22px;">✕</button>
        </div>
        <form method="POST">
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Kode SKU</label>
                    <input type="text" name="kode" class="form-input" placeholder="LMP-020" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Stok Awal (Unit)</label>
                    <input type="number" name="stok" class="form-input" placeholder="0" min="0" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Lengkap Barang</label>
                <input type="text" name="nama" class="form-input" placeholder="Contoh: Lampu LED 5W Warm White Osram" required>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select">
                        <option>Lampu &amp; Penerangan</option>
                        <option>Kabel</option>
                        <option>Colokan &amp; Saklar</option>
                        <option>Fitting &amp; Aksesori</option>
                        <option>Panel &amp; MCB</option>
                        <option>Lainnya</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Min. Stok (Peringatan)</label>
                    <input type="number" name="min_stok" class="form-input" placeholder="5" min="1" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Harga Jual (Rp)</label>
                <input type="number" name="harga" class="form-input" placeholder="0" min="0" required>
            </div>
            <div style="display:flex; gap:10px; margin-top:4px;">
                <button type="submit" name="tambah_barang" class="btn btn-amber" style="flex:1">
                    <span class="material-symbols-outlined">save</span> Simpan ke Katalog
                </button>
                <button type="button" onclick="document.getElementById('modalTambah').classList.remove('show')" class="btn btn-ghost">Batal</button>
            </div>
        </form>
    </div>
</div>

<script>
var filterAktif = 'semua';
function filterTab(t) {
    filterAktif = t;
    ['semua','aktif','nonaktif','kritis'].forEach(function(k){ var b=document.getElementById('tab-'+k); if(b) b.classList.remove('on'); });
    document.getElementById('tab-'+t).classList.add('on');
    cariBarang();
}
function cariBarang() {
    var kata  = document.getElementById('searchBarang').value.toLowerCase().trim();
    var rows  = document.querySelectorAll('.baris-brg');
    var jml   = 0;
    rows.forEach(function(tr) {
        var aktif  = tr.getAttribute('data-aktif') === '1';
        var kritis = tr.getAttribute('data-kritis') === '1';
        var lolos  = true;
        if (filterAktif === 'aktif')    lolos = aktif;
        if (filterAktif === 'nonaktif') lolos = !aktif;
        if (filterAktif === 'kritis')   lolos = kritis && aktif;
        var cari = kata === '' || tr.textContent.toLowerCase().indexOf(kata) !== -1;
        if (lolos && cari) { tr.style.display = ''; jml++; } else { tr.style.display = 'none'; }
    });
    var info = document.getElementById('infoHasil');
    var pK   = document.getElementById('pesanKosong');
    var wT   = document.getElementById('wrapTbl');
    info.textContent = jml > 0 ? 'Tampil: ' + jml + ' barang' : '';
    if (jml === 0) { pK.style.display='block'; wT.style.display='none'; }
    else           { pK.style.display='none';  wT.style.display='block'; }
}
</script>

<?php
// ==============================================================
// OWNER — Pantau Toko (Dashboard)
// ==============================================================
elseif (!$is_admin && $view == 'dashboard'):
    $q_stat = $koneksi->query("SELECT SUM(total) as omset, COUNT(id) as trx FROM penjualan WHERE DATE(tanggal)=CURDATE() AND tipe_transaksi='keluar'");
    $stat   = $q_stat->fetch_assoc();

    $q_kritis = $koneksi->query("SELECT * FROM barang WHERE stok <= min_stok AND aktif=1");
    $jml_kritis = $q_kritis->num_rows;

    $q_total_brg = $koneksi->query("SELECT COUNT(*) as jml FROM barang WHERE aktif=1");
    $total_brg   = $q_total_brg->fetch_assoc()['jml'];

    $q_omset_bln = $koneksi->query("SELECT SUM(total) as omset FROM penjualan WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW()) AND tipe_transaksi='keluar'");
    $omset_bln   = $q_omset_bln->fetch_assoc()['omset'] ?: 0;

    $chart_labels = []; $chart_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $tgl = date('Y-m-d', strtotime("-$i days"));
        $chart_labels[] = date('d M', strtotime($tgl));
        $qh = $koneksi->query("SELECT SUM(total) as o FROM penjualan WHERE DATE(tanggal)='$tgl' AND tipe_transaksi='keluar'");
        $hh = $qh->fetch_assoc();
        $chart_data[] = $hh['o'] ? (int)$hh['o'] : 0;
    }

    // ============================================================
    // DATA UNTUK AI INSIGHT
    // ============================================================

    // 1. Barang dengan penjualan 30 hari terakhir
    $q_jual30 = $koneksi->query("
        SELECT b.kode, b.nama, b.kategori, b.stok, b.min_stok, b.harga,
               COALESCE(SUM(p.qty), 0)   AS total_terjual,
               COALESCE(SUM(p.total), 0) AS nilai_terjual,
               COUNT(p.id)               AS frekuensi
        FROM barang b
        LEFT JOIN penjualan p
               ON p.kode_barang = b.kode
              AND p.tipe_transaksi = 'keluar'
              AND p.tanggal >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        WHERE b.aktif = 1
        GROUP BY b.kode
    ");

    $semua_brg       = [];
    $rekomendasi_restok   = [];   // stok kritis + laku
    $rekomendasi_kurangi  = [];   // tidak laku + stok masih banyak
    $rekomendasi_push     = [];   // penjualan rendah tapi margin bagus / belum pernah dipromosikan

    $total_terjual_all = 0;
    while ($rb = $q_jual30->fetch_assoc()) {
        $semua_brg[]        = $rb;
        $total_terjual_all += $rb['total_terjual'];
    }

    // Hitung rata-rata penjualan untuk benchmark
    $avg_terjual = count($semua_brg) > 0 ? $total_terjual_all / count($semua_brg) : 0;

    foreach ($semua_brg as $b) {
        $kritis        = $b['stok'] <= $b['min_stok'];
        $stok_banyak   = $b['stok'] >= $b['min_stok'] * 3;
        $laku          = $b['total_terjual'] >= $avg_terjual * 0.6;   // minimal 60% dari rata-rata
        $tidak_laku    = $b['total_terjual'] <= $avg_terjual * 0.2;   // di bawah 20% rata-rata
        $margin_bagus  = $b['harga'] >= 25000;                          // harga jual ≥ 25rb = margin layak

        // Restok segera: stok kritis & barang laku
        if ($kritis && $b['total_terjual'] > 0) {
            $rekomendasi_restok[] = $b;
        }

        // Kurangi stok: tidak laku & stok masih banyak
        if ($tidak_laku && $stok_banyak) {
            $rekomendasi_kurangi[] = $b;
        }

        // Push penjualan: barang yang penjualannya di bawah potensinya
        // (margin bagus, belum banyak terjual, stok ada, belum masuk kategori kritis)
        if (!$kritis && $margin_bagus && $b['total_terjual'] < $avg_terjual * 0.5 && $b['stok'] > 0) {
            $rekomendasi_push[] = $b;
        }
    }

    // Urutkan: restok → yang stoknya paling kritis duluan
    usort($rekomendasi_restok,  function($a,$b){ return $a['stok'] - $b['stok']; });
    // Kurangi → yang paling tidak laku duluan
    usort($rekomendasi_kurangi, function($a,$b){ return $a['total_terjual'] - $b['total_terjual']; });
    // Push → yang margin paling tinggi duluan
    usort($rekomendasi_push,    function($a,$b){ return $b['harga'] - $a['harga']; });

    // Batasi masing-masing 5 item
    $rekomendasi_restok  = array_slice($rekomendasi_restok,  0, 5);
    $rekomendasi_kurangi = array_slice($rekomendasi_kurangi, 0, 5);
    $rekomendasi_push    = array_slice($rekomendasi_push,    0, 6);

    // Waktu generate insight
    $insight_time = date('d M Y, H:i') . ' WIB';
?>

<!-- KPI CARDS -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-ikon" style="background:var(--emerald-100); color:var(--emerald-700)">
            <span class="material-symbols-outlined">payments</span>
        </div>
        <div class="kpi-label">Omset Hari Ini</div>
        <div class="kpi-nilai">Rp <?= number_format($stat['omset']?:0,0,',','.') ?></div>
        <div class="kpi-sub"><?= $stat['trx']?:0 ?> nota penjualan</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-ikon" style="background:var(--amber-100); color:var(--amber-600)">
            <span class="material-symbols-outlined">calendar_month</span>
        </div>
        <div class="kpi-label">Omset Bulan Ini</div>
        <div class="kpi-nilai">Rp <?= number_format($omset_bln,0,',','.') ?></div>
        <div class="kpi-sub"><?= date('F Y') ?></div>
    </div>
    <div class="kpi-card" style="border-color:<?= $jml_kritis > 0 ? 'var(--red-300)' : 'var(--slate-200)' ?>">
        <div class="kpi-ikon" style="background:<?= $jml_kritis > 0 ? 'var(--red-100)' : 'var(--emerald-100)' ?>; color:<?= $jml_kritis > 0 ? 'var(--red-600)' : 'var(--emerald-700)' ?>">
            <span class="material-symbols-outlined"><?= $jml_kritis > 0 ? 'warning' : 'inventory_2' ?></span>
        </div>
        <div class="kpi-label">Stok Kritis</div>
        <div class="kpi-nilai" style="color:<?= $jml_kritis > 0 ? 'var(--red-600)' : 'var(--emerald-700)' ?>"><?= $jml_kritis ?> jenis</div>
        <div class="kpi-sub"><?= $jml_kritis > 0 ? 'Perlu segera direstok' : 'Semua stok aman' ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-ikon" style="background:var(--sky-100); color:var(--sky-700)">
            <span class="material-symbols-outlined">category</span>
        </div>
        <div class="kpi-label">Total Jenis Barang</div>
        <div class="kpi-nilai"><?= $total_brg ?> jenis</div>
        <div class="kpi-sub">Barang aktif di katalog</div>
    </div>
</div>

<!-- Grafik -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Grafik Omset — 7 Hari Terakhir</div>
            <div class="card-sub">Dari semua transaksi penjualan yang dicatat kasir</div>
        </div>
        <button onclick="window.print()" class="btn btn-amber btn-sm no-print">
            <span class="material-symbols-outlined">print</span> Cetak
        </button>
    </div>
    <div class="chart-wrap"><canvas id="omsetChart"></canvas></div>
</div>

<!-- ============================================================ -->
<!-- AI INSIGHT PANEL                                             -->
<!-- ============================================================ -->
<div class="ai-panel">
    <div class="ai-panel-header">
        <div style="display:flex; align-items:center; gap:12px;">
            <div class="ai-badge-icon">✦</div>
            <div>
                <div class="ai-panel-title">Rekomendasi Cerdas Sedjati</div>
                <div class="ai-panel-sub">Analisis otomatis berdasarkan data transaksi 30 hari terakhir · Diperbarui: <?= $insight_time ?></div>
            </div>
        </div>
        <div style="display:flex; gap:8px;">
            <span class="ai-status-dot"></span>
            <span style="font-size:12px; color:#a5f3c3; font-weight:600;">Analisis Aktif</span>
        </div>
    </div>

    <div class="ai-grid">

        <!-- KARTU 1: Prioritas Restok -->
        <div class="ai-card ai-card-red">
            <div class="ai-card-label">
                <span class="ai-label-dot ai-dot-red"></span>
                PRIORITAS RESTOK SEGERA
            </div>
            <div class="ai-card-desc">
                Barang berikut stoknya kritis <em>dan</em> memiliki penjualan aktif dalam 30 hari terakhir. Kulakan sesegera mungkin agar tidak kehilangan penjualan.
            </div>
            <?php if (count($rekomendasi_restok) > 0): ?>
            <div class="ai-item-list">
                <?php foreach ($rekomendasi_restok as $item): ?>
                <div class="ai-item">
                    <div class="ai-item-left">
                        <div class="ai-item-nama"><?= htmlspecialchars($item['nama']) ?></div>
                        <div class="ai-item-meta">
                            <span class="ai-meta-tag"><?= htmlspecialchars($item['kategori']) ?></span>
                            <span class="ai-meta-tag ai-tag-red">Terjual <?= $item['total_terjual'] ?> unit / 30 hari</span>
                        </div>
                    </div>
                    <div class="ai-item-right">
                        <div class="ai-stok-now">Sisa: <strong><?= $item['stok'] ?></strong></div>
                        <div class="ai-stok-saran">Kulak min. <strong><?= $item['min_stok'] * 3 ?></strong></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="ai-empty">✔ Tidak ada barang yang perlu restok segera saat ini.</div>
            <?php endif; ?>
        </div>

        <!-- KARTU 2: Kurangi Stok -->
        <div class="ai-card ai-card-amber">
            <div class="ai-card-label">
                <span class="ai-label-dot ai-dot-amber"></span>
                JANGAN STOK BERLEBIHAN
            </div>
            <div class="ai-card-desc">
                Barang ini hampir tidak terjual dalam 30 hari terakhir, tapi stok masih banyak. Sebaiknya tidak dikulak ulang sampai stok habis terjual.
            </div>
            <?php if (count($rekomendasi_kurangi) > 0): ?>
            <div class="ai-item-list">
                <?php foreach ($rekomendasi_kurangi as $item): ?>
                <div class="ai-item">
                    <div class="ai-item-left">
                        <div class="ai-item-nama"><?= htmlspecialchars($item['nama']) ?></div>
                        <div class="ai-item-meta">
                            <span class="ai-meta-tag"><?= htmlspecialchars($item['kategori']) ?></span>
                            <span class="ai-meta-tag ai-tag-amber">
                                <?= $item['total_terjual'] == 0 ? 'Belum terjual 30 hari' : 'Terjual hanya '.$item['total_terjual'].' unit' ?>
                            </span>
                        </div>
                    </div>
                    <div class="ai-item-right">
                        <div class="ai-stok-now">Stok: <strong><?= $item['stok'] ?></strong></div>
                        <div class="ai-stok-saran" style="color:#fbbf24">Tahan kulakan</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="ai-empty">✔ Semua barang memiliki perputaran stok yang wajar.</div>
            <?php endif; ?>
        </div>

        <!-- KARTU 3: Push Penjualan -->
        <div class="ai-card ai-card-sky" style="grid-column: 1 / -1;">
            <div class="ai-card-label">
                <span class="ai-label-dot ai-dot-sky"></span>
                PELUANG — BARANG YANG BISA DIDORONG PENJUALANNYA
            </div>
            <div class="ai-card-desc">
                Barang berikut memiliki harga jual yang layak dan stok tersedia, tapi penjualannya masih di bawah potensi. Bisa dipertimbangkan untuk dipromosikan, ditawarkan ke pelanggan, atau ditaruh di posisi yang lebih terlihat.
            </div>
            <?php if (count($rekomendasi_push) > 0): ?>
            <div class="ai-push-grid">
                <?php foreach ($rekomendasi_push as $item):
                    $persen = $avg_terjual > 0 ? round(($item['total_terjual'] / $avg_terjual) * 100) : 0;
                    $persen = min($persen, 100);
                ?>
                <div class="ai-push-item">
                    <div class="ai-push-nama"><?= htmlspecialchars($item['nama']) ?></div>
                    <div class="ai-push-meta">
                        <span><?= htmlspecialchars($item['kategori']) ?></span>
                        <span class="text-mono" style="color:#7dd3fc">Rp <?= number_format($item['harga'],0,',','.') ?></span>
                    </div>
                    <div class="ai-push-bar-wrap">
                        <div class="ai-push-bar-bg">
                            <div class="ai-push-bar-fill" style="width:<?= $persen ?>%"></div>
                        </div>
                        <span class="ai-push-bar-label"><?= $item['total_terjual'] ?> unit terjual (<?= $persen ?>% dari rata-rata)</span>
                    </div>
                    <div class="ai-push-stok">Stok tersedia: <strong><?= $item['stok'] ?></strong> unit</div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="ai-empty">✔ Semua barang aktif sudah memiliki penjualan yang baik.</div>
            <?php endif; ?>
        </div>

    </div><!-- end ai-grid -->
</div><!-- end ai-panel -->

<!-- Stok Kritis -->
<?php if ($jml_kritis > 0): ?>
<div class="card" style="border-color:var(--red-300)">
    <div class="card-header">
        <div>
            <div class="card-title" style="color:var(--red-600)">⚠ Barang Perlu Segera Direstok</div>
            <div class="card-sub"><?= $jml_kritis ?> jenis barang di bawah batas minimum stok</div>
        </div>
        <span class="bdg bdg-red"><?= $jml_kritis ?> Barang</span>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Nama Barang</th>
                    <th>SKU</th>
                    <th class="col-c">Sisa Stok</th>
                    <th class="col-c">Batas Min.</th>
                    <th class="col-c">Saran Kulakan</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $q_kritis->fetch_assoc()): ?>
                <tr>
                    <td class="fw-bold"><?= htmlspecialchars($row['nama']) ?></td>
                    <td><span class="mono" style="font-size:12px; color:var(--amber-600)"><?= $row['kode'] ?></span></td>
                    <td class="col-c"><span class="bdg bdg-red mono"><?= $row['stok'] ?> unit</span></td>
                    <td class="col-c" style="color:var(--slate-400)"><?= $row['min_stok'] ?> unit</td>
                    <td class="col-c"><span class="bdg bdg-amber">min. <?= $row['min_stok']*2 ?> unit</span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
new Chart(document.getElementById('omsetChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{ label:'Omset', data: <?= json_encode($chart_data) ?>,
            borderColor:'#F59E0B', backgroundColor:'rgba(245,158,11,0.08)',
            borderWidth:2.5, pointBackgroundColor:'#F59E0B', pointRadius:4, fill:true, tension:0.3 }]
    },
    options: {
        responsive:true, maintainAspectRatio:false,
        plugins: { legend:{display:false}, tooltip:{callbacks:{label:function(c){return 'Rp '+c.parsed.y.toLocaleString('id-ID');}}} },
        scales: {
            y: { ticks:{color:'#64748B',callback:function(v){return 'Rp '+(v/1000).toFixed(0)+'rb';}}, grid:{color:'#F1F5F9'} },
            x: { ticks:{color:'#64748B'}, grid:{color:'#F1F5F9'} }
        }
    }
});
</script>

<?php
// ==============================================================
// OWNER — Laporan Keuangan
// ==============================================================
elseif (!$is_admin && $view == 'laporan'):
    $q_lap  = $koneksi->query("SELECT SUM(total) as omset FROM penjualan WHERE tipe_transaksi='keluar'");
    $omset  = $q_lap->fetch_assoc()['omset'] ?: 0;
    $laba   = $omset * 0.275;

    $q_bln = $koneksi->query("SELECT DATE_FORMAT(tanggal,'%Y-%m') as bln, DATE_FORMAT(tanggal,'%b %Y') as label, SUM(total) as omset FROM penjualan WHERE tipe_transaksi='keluar' GROUP BY DATE_FORMAT(tanggal,'%Y-%m') ORDER BY bln");
    $bln_labels = []; $bln_data = [];
    while ($rb = $q_bln->fetch_assoc()) { $bln_labels[] = $rb['label']; $bln_data[] = (int)$rb['omset']; }

    $q_grp = $koneksi->query("SELECT nama_barang, kode_barang, SUM(qty) as jml, SUM(total) as duit FROM penjualan WHERE tipe_transaksi='keluar' GROUP BY kode_barang, nama_barang ORDER BY duit DESC");
?>

<div class="kpi-grid" style="grid-template-columns:repeat(2,1fr)">
    <div class="kpi-card">
        <div class="kpi-ikon" style="background:var(--amber-100); color:var(--amber-600)">
            <span class="material-symbols-outlined">account_balance_wallet</span>
        </div>
        <div class="kpi-label">Total Omset Keseluruhan</div>
        <div class="kpi-nilai" style="font-size:26px">Rp <?= number_format($omset,0,',','.') ?></div>
    </div>
    <div class="kpi-card" style="border-color:var(--emerald-500)">
        <div class="kpi-ikon" style="background:var(--emerald-100); color:var(--emerald-700)">
            <span class="material-symbols-outlined">trending_up</span>
        </div>
        <div class="kpi-label">Est. Keuntungan Bersih (27.5%)</div>
        <div class="kpi-nilai" style="font-size:26px; color:var(--emerald-700)">Rp <?= number_format($laba,0,',','.') ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Grafik Omset per Bulan</div>
        <button onclick="window.print()" class="btn btn-amber btn-sm no-print">
            <span class="material-symbols-outlined">print</span> Cetak
        </button>
    </div>
    <div class="chart-wrap"><canvas id="barChart"></canvas></div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">Rincian Perputaran Stok Per Barang</div>
    </div>
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr>
                <th>Nama Barang</th>
                <th>SKU</th>
                <th class="col-c">Unit Terjual</th>
                <th class="col-r">Total Pendapatan</th>
            </tr></thead>
            <tbody>
                <?php if ($q_grp->num_rows > 0): while ($row = $q_grp->fetch_assoc()): ?>
                <tr>
                    <td class="fw-bold"><?= htmlspecialchars($row['nama_barang']?:$row['kode_barang']) ?></td>
                    <td><span class="mono" style="font-size:12px; color:var(--amber-600)"><?= $row['kode_barang'] ?></span></td>
                    <td class="col-c"><span class="bdg bdg-amber"><?= $row['jml'] ?> unit</span></td>
                    <td class="col-r mono text-green fw-bold">Rp <?= number_format($row['duit'],0,',','.') ?></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="4" style="text-align:center;padding:30px;color:var(--slate-400)">Belum ada data transaksi.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot><tr>
                <td colspan="3"><strong>TOTAL KESELURUHAN</strong></td>
                <td class="col-r mono"><strong>Rp <?= number_format($omset,0,',','.') ?></strong></td>
            </tr></tfoot>
        </table>
    </div>
</div>

<script>
new Chart(document.getElementById('barChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($bln_labels) ?>,
        datasets: [{ label:'Omset', data: <?= json_encode($bln_data) ?>,
            backgroundColor:'#F59E0B', borderRadius:6, borderWidth:0 }]
    },
    options: {
        responsive:true, maintainAspectRatio:false,
        plugins: { legend:{display:false}, tooltip:{callbacks:{label:function(c){return 'Rp '+c.parsed.y.toLocaleString('id-ID');}}} },
        scales: {
            y: { ticks:{color:'#64748B',callback:function(v){return 'Rp '+(v/1000).toFixed(0)+'rb';}}, grid:{color:'#F1F5F9'} },
            x: { ticks:{color:'#64748B'}, grid:{display:false} }
        }
    }
});
</script>

<?php
// ==============================================================
// OWNER — Riwayat Transaksi
// ==============================================================
elseif (!$is_admin && $view == 'history'):
    $f_tipe   = isset($_GET['tipe'])   ? $_GET['tipe']   : 'semua';
    $f_dari   = isset($_GET['dari'])   ? $_GET['dari']   : '';
    $f_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : '';
    $f_cepat  = isset($_GET['cepat'])  ? $_GET['cepat']  : '';
    $expand   = isset($_GET['expand']) ? $_GET['expand'] : ''; // no_nota yang di-expand

    if ($f_cepat == 'hari')  { $f_dari = date('Y-m-d'); $f_sampai = date('Y-m-d'); }
    if ($f_cepat == '7hari') { $f_dari = date('Y-m-d', strtotime('-6 days')); $f_sampai = date('Y-m-d'); }
    if ($f_cepat == 'bulan') { $f_dari = date('Y-m-01'); $f_sampai = date('Y-m-d'); }

    // Untuk penjualan (keluar): tampilkan per nota dari tabel nota
    // Untuk restok (masuk): tampilkan per baris dari tabel penjualan
    $w_tgl  = "";
    if ($f_dari != '')   $w_tgl .= " AND DATE(tanggal) >= '" . $koneksi->real_escape_string($f_dari)   . "'";
    if ($f_sampai != '') $w_tgl .= " AND DATE(tanggal) <= '" . $koneksi->real_escape_string($f_sampai) . "'";

    if ($f_tipe == 'masuk') {
        // Hanya restok — per item
        $riwayat = $koneksi->query("SELECT * FROM penjualan WHERE tipe_transaksi='masuk' $w_tgl ORDER BY tanggal DESC LIMIT 100");
        $q_ttl   = $koneksi->query("SELECT SUM(total) as t, COUNT(*) as c FROM penjualan WHERE tipe_transaksi='masuk' $w_tgl");
    } elseif ($f_tipe == 'keluar') {
        // Hanya penjualan — per nota
        $riwayat = $koneksi->query("SELECT * FROM nota WHERE 1=1 $w_tgl ORDER BY tanggal DESC LIMIT 100");
        $q_ttl   = $koneksi->query("SELECT SUM(total_nota) as t, COUNT(*) as c FROM nota WHERE 1=1 $w_tgl");
    } else {
        // Semua: nota penjualan + restok masuk
        $riwayat = null; // akan di-handle dua query terpisah
        $q_ttl   = $koneksi->query("
            SELECT SUM(x.t) as t, SUM(x.c) as c FROM (
                SELECT SUM(total_nota) as t, COUNT(*) as c FROM nota WHERE 1=1 $w_tgl
                UNION ALL
                SELECT SUM(total) as t, COUNT(*) as c FROM penjualan WHERE tipe_transaksi='masuk' $w_tgl
            ) x
        ");
    }
    $total_filter = $q_ttl->fetch_assoc();
?>

<div class="card no-print">
    <div class="date-filter-bar">
        <label>Filter Cepat:</label>
        <a href="?view=history&cepat=hari"  class="date-btn <?= $f_cepat=='hari'  ?'on':'' ?>">Hari Ini</a>
        <a href="?view=history&cepat=7hari" class="date-btn <?= $f_cepat=='7hari' ?'on':'' ?>">7 Hari</a>
        <a href="?view=history&cepat=bulan" class="date-btn <?= $f_cepat=='bulan' ?'on':'' ?>">Bulan Ini</a>
        <span style="margin:0 6px; color:var(--slate-300)">|</span>
        <form method="GET" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="hidden" name="view" value="history">
            <select name="tipe" class="form-select" style="width:160px; height:34px; font-size:12px;">
                <option value="semua"  <?= $f_tipe=='semua'  ?'selected':'' ?>>Semua Tipe</option>
                <option value="keluar" <?= $f_tipe=='keluar' ?'selected':'' ?>>Penjualan (per Nota)</option>
                <option value="masuk"  <?= $f_tipe=='masuk'  ?'selected':'' ?>>Restok Masuk</option>
            </select>
            <input type="date" name="dari"   value="<?= htmlspecialchars($f_dari) ?>"   class="form-input" style="width:150px; height:34px; font-size:12px;">
            <span style="font-size:12px; color:var(--slate-400)">s/d</span>
            <input type="date" name="sampai" value="<?= htmlspecialchars($f_sampai) ?>" class="form-input" style="width:150px; height:34px; font-size:12px;">
            <button type="submit" class="btn btn-amber btn-sm">
                <span class="material-symbols-outlined" style="font-size:16px">filter_alt</span> Terapkan
            </button>
            <a href="?view=history" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Riwayat Transaksi</div>
            <div class="card-sub"><?= number_format($total_filter['c']?:0,0,',','.') ?> transaksi — Total: Rp <?= number_format($total_filter['t']?:0,0,',','.') ?></div>
        </div>
    </div>

    <?php if ($f_tipe == 'masuk'): ?>
    <!-- TAMPILAN RESTOK: per item -->
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr>
                <th>No. Nota</th>
                <th>Tanggal</th>
                <th>Nama Barang</th>
                <th class="col-c">Qty</th>
                <th>Vendor</th>
                <th class="col-r">Total Beli</th>
            </tr></thead>
            <tbody>
                <?php if ($riwayat && $riwayat->num_rows > 0):
                    while ($row = $riwayat->fetch_assoc()): ?>
                <tr>
                    <td><span class="mono" style="color:var(--emerald-700); font-size:12px"><?= htmlspecialchars($row['no_nota']) ?></span></td>
                    <td style="font-size:12px; white-space:nowrap">
                        <?= date('d M Y', strtotime($row['tanggal'])) ?><br>
                        <span style="color:var(--slate-400)"><?= date('H:i', strtotime($row['tanggal'])) ?></span>
                    </td>
                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($row['nama_barang']?:$row['kode_barang']) ?></div>
                        <div style="font-size:11px; color:var(--slate-400)"><?= $row['kode_barang'] ?></div>
                    </td>
                    <td class="col-c"><span class="bdg bdg-green mono">+<?= $row['qty'] ?></span></td>
                    <td style="font-size:12px; color:var(--slate-500)"><?= htmlspecialchars($row['vendor']) ?></td>
                    <td class="col-r mono fw-bold text-green">Rp <?= number_format($row['total'],0,',','.') ?></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--slate-400)">Tidak ada data restok.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php else: ?>
    <!-- TAMPILAN PENJUALAN & SEMUA: per nota, bisa expand -->
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr>
                <th>No. Nota</th>
                <th>Tanggal &amp; Waktu</th>
                <th>Deskripsi / Catatan</th>
                <th class="col-c">Jml Item</th>
                <th class="col-r">Total Nota</th>
                <th class="col-c">Detail</th>
            </tr></thead>
            <tbody>
                <?php
                // Query nota penjualan
                $q_nota = $koneksi->query("SELECT * FROM nota WHERE 1=1 $w_tgl ORDER BY tanggal DESC LIMIT 100");
                if ($q_nota && $q_nota->num_rows > 0):
                    while ($row = $q_nota->fetch_assoc()):
                        $is_expand = ($expand == $row['no_nota']);
                ?>
                <tr style="<?= $is_expand ? 'background:var(--amber-50)' : '' ?>">
                    <td><span class="mono" style="color:var(--amber-600); font-size:12px; font-weight:700"><?= htmlspecialchars($row['no_nota']) ?></span></td>
                    <td style="font-size:12px; white-space:nowrap">
                        <?= date('d M Y', strtotime($row['tanggal'])) ?><br>
                        <span style="color:var(--slate-400)"><?= date('H:i', strtotime($row['tanggal'])) ?></span>
                    </td>
                    <td style="font-size:13px; color:var(--slate-600)">
                        <?= htmlspecialchars($row['deskripsi'] ?: '—') ?>
                    </td>
                    <td class="col-c">
                        <span class="bdg bdg-amber"><?= $row['jml_item'] ?> item</span>
                    </td>
                    <td class="col-r mono fw-bold text-red">Rp <?= number_format($row['total_nota'],0,',','.') ?></td>
                    <td class="col-c">
                        <?php
                        $link_param = http_build_query(['view'=>'history','tipe'=>$f_tipe,'cepat'=>$f_cepat,'dari'=>$f_dari,'sampai'=>$f_sampai,'expand'=> $is_expand ? '' : $row['no_nota']]);
                        ?>
                        <a href="?<?= $link_param ?>" class="btn btn-ghost btn-sm">
                            <span class="material-symbols-outlined" style="font-size:16px"><?= $is_expand ? 'expand_less' : 'expand_more' ?></span>
                        </a>
                    </td>
                </tr>
                <?php if ($is_expand):
                    $q_detail = $koneksi->query("SELECT * FROM penjualan WHERE no_nota='" . $koneksi->real_escape_string($row['no_nota']) . "' AND tipe_transaksi='keluar'");
                ?>
                <tr>
                    <td colspan="6" style="padding:0; background:var(--amber-50);">
                        <div style="padding:12px 20px; border-top:1px solid var(--amber-500)20;">
                            <table style="width:100%; font-size:12px; border-collapse:collapse;">
                                <thead>
                                    <tr style="color:var(--slate-500);">
                                        <th style="padding:4px 8px; text-align:left; font-weight:700; text-transform:uppercase; font-size:11px;">Barang</th>
                                        <th style="padding:4px 8px; text-align:center; font-size:11px; font-weight:700;">Qty</th>
                                        <th style="padding:4px 8px; text-align:right; font-size:11px; font-weight:700;">Harga Satuan</th>
                                        <th style="padding:4px 8px; text-align:right; font-size:11px; font-weight:700;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($d = $q_detail->fetch_assoc()):
                                        $harga_sat = $d['qty'] > 0 ? $d['total'] / $d['qty'] : 0;
                                    ?>
                                    <tr style="border-top:1px solid #e2e8f020;">
                                        <td style="padding:5px 8px; font-weight:600"><?= htmlspecialchars($d['nama_barang']) ?></td>
                                        <td style="padding:5px 8px; text-align:center; font-family:var(--font-mono)"><?= $d['qty'] ?></td>
                                        <td style="padding:5px 8px; text-align:right; font-family:var(--font-mono)">Rp <?= number_format($harga_sat,0,',','.') ?></td>
                                        <td style="padding:5px 8px; text-align:right; font-family:var(--font-mono); font-weight:700">Rp <?= number_format($d['total'],0,',','.') ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                                <tfoot>
                                    <tr style="border-top:2px solid var(--amber-500)40;">
                                        <td colspan="3" style="padding:6px 8px; font-weight:700; text-align:right">TOTAL NOTA</td>
                                        <td style="padding:6px 8px; text-align:right; font-family:var(--font-mono); font-weight:700; color:var(--amber-600)">Rp <?= number_format($row['total_nota'],0,',','.') ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endwhile; else: ?>
                <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--slate-400)">Tidak ada nota penjualan pada filter ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php
// ==============================================================
// OWNER — Pusat Cetak Laporan
// ==============================================================
elseif (!$is_admin && $view == 'cetak'):

    // Ambil semua data yang dibutuhkan untuk cetak
    $bln_cetak  = isset($_GET['bln']) ? $_GET['bln'] : date('Y-m');
    $bln_label  = date('F Y', strtotime($bln_cetak . '-01'));

    // Rekap penjualan bulanan per barang
    $q_rekap = $koneksi->query("
        SELECT nama_barang, kode_barang,
               SUM(CASE WHEN tipe_transaksi='keluar' THEN qty  ELSE 0 END) as qty_keluar,
               SUM(CASE WHEN tipe_transaksi='keluar' THEN total ELSE 0 END) as nilai_keluar,
               SUM(CASE WHEN tipe_transaksi='masuk'  THEN qty  ELSE 0 END) as qty_masuk,
               SUM(CASE WHEN tipe_transaksi='masuk'  THEN total ELSE 0 END) as nilai_masuk
        FROM penjualan
        WHERE DATE_FORMAT(tanggal,'%Y-%m') = '" . $koneksi->real_escape_string($bln_cetak) . "'
        GROUP BY kode_barang, nama_barang
        ORDER BY nama_barang
    ");

    // Transaksi harian bulan ini
    $q_harian = $koneksi->query("
        SELECT DATE(tanggal) as tgl,
               SUM(CASE WHEN tipe_transaksi='keluar' THEN total ELSE 0 END) as omset,
               SUM(CASE WHEN tipe_transaksi='masuk'  THEN total ELSE 0 END) as pembelian,
               COUNT(CASE WHEN tipe_transaksi='keluar' THEN 1 END) as nota
        FROM penjualan
        WHERE DATE_FORMAT(tanggal,'%Y-%m') = '" . $koneksi->real_escape_string($bln_cetak) . "'
        GROUP BY DATE(tanggal)
        ORDER BY tgl
    ");

    // Semua nota masuk bulan ini
    $q_masuk_print = $koneksi->query("
        SELECT * FROM penjualan
        WHERE tipe_transaksi='masuk' AND DATE_FORMAT(tanggal,'%Y-%m') = '" . $koneksi->real_escape_string($bln_cetak) . "'
        ORDER BY tanggal
    ");

    // Total
    $q_ttl = $koneksi->query("SELECT SUM(CASE WHEN tipe_transaksi='keluar' THEN total ELSE 0 END) as omset, SUM(CASE WHEN tipe_transaksi='masuk' THEN total ELSE 0 END) as beli FROM penjualan WHERE DATE_FORMAT(tanggal,'%Y-%m')='" . $koneksi->real_escape_string($bln_cetak) . "'");
    $ttl   = $q_ttl->fetch_assoc();

    // Stok saat ini
    $q_stok_print = $koneksi->query("SELECT * FROM barang ORDER BY kategori, nama");
?>

<!-- Pilih bulan -->
<div class="card no-print">
    <div class="card-header">
        <div>
            <div class="card-title">Pusat Cetak Laporan</div>
            <div class="card-sub">Pilih bulan, lalu klik Cetak — semua laporan akan keluar dalam satu dokumen</div>
        </div>
        <div style="display:flex; gap:10px; align-items:center;">
            <form method="GET" style="display:flex; gap:8px; align-items:center;">
                <input type="hidden" name="view" value="cetak">
                <label class="form-label" style="margin:0; white-space:nowrap">Bulan:</label>
                <input type="month" name="bln" value="<?= $bln_cetak ?>" class="form-input" style="width:180px; height:38px;">
                <button type="submit" class="btn btn-amber btn-sm">Tampilkan</button>
            </form>
            <button onclick="window.print()" class="btn btn-slate">
                <span class="material-symbols-outlined">print</span> Cetak Semua Laporan
            </button>
        </div>
    </div>
    <div style="background:var(--sky-50); border:1px solid #7dd3fc; border-radius:8px; padding:12px 16px; font-size:13px; color:var(--sky-700);">
        <strong>Laporan yang akan dicetak:</strong> (1) Rekap Pembelian Supplier &amp; Stok Masuk &nbsp;|&nbsp;
        (2) Stok Barang Aktif &nbsp;|&nbsp;
        (3) Rekap Pemasukan &amp; Pengeluaran Bulanan &nbsp;|&nbsp;
        (4) Transaksi Harian
    </div>
</div>

<!-- Preview ringkasan -->
<div class="col-2-eq no-print">
    <div class="card">
        <div class="kpi-label">Total Penjualan <?= $bln_label ?></div>
        <div class="kpi-nilai" style="font-size:24px; color:var(--emerald-700)">Rp <?= number_format($ttl['omset']?:0,0,',','.') ?></div>
    </div>
    <div class="card">
        <div class="kpi-label">Total Pembelian Supplier <?= $bln_label ?></div>
        <div class="kpi-nilai" style="font-size:24px; color:var(--red-600)">Rp <?= number_format($ttl['beli']?:0,0,',','.') ?></div>
    </div>
</div>

<!-- ==========================================
     KONTEN KHUSUS CETAK (hanya muncul saat print)
     ========================================== -->
<div class="print-only">

    <!-- HALAMAN 1: Header dokumen -->
    <div class="print-section">
        <div class="print-header">
            <h1>⚡ <?= htmlspecialchars($nama_toko) ?></h1>
            <p><?= htmlspecialchars($alamat_toko) ?></p>
            <p style="margin-top:6px; font-size:13px; font-weight:700;">LAPORAN OPERASIONAL TOKO — <?= strtoupper($bln_label) ?></p>
            <p style="font-size:11px; color:#666">Dicetak: <?= date('d/m/Y H:i:s') ?> &nbsp;|&nbsp; Disiapkan oleh Sistem POS Sedjati</p>
        </div>

        <!-- Ringkasan KPI -->
        <table class="print-tbl">
            <thead><tr>
                <th colspan="2" style="text-align:center; font-size:12px">RINGKASAN KEUANGAN BULAN <?= strtoupper($bln_label) ?></th>
            </tr></thead>
            <tbody>
                <tr><td>Total Omset Penjualan</td><td class="r mono-print"><strong>Rp <?= number_format($ttl['omset']?:0,0,',','.') ?></strong></td></tr>
                <tr><td>Total Pembelian Supplier</td><td class="r mono-print">Rp <?= number_format($ttl['beli']?:0,0,',','.') ?></td></tr>
                <tr><td>Estimasi Keuntungan Kotor (27.5%)</td><td class="r mono-print" style="color:green"><strong>Rp <?= number_format(($ttl['omset']?:0)*0.275,0,',','.') ?></strong></td></tr>
            </tbody>
        </table>
    </div>

    <!-- HALAMAN 2: Barang masuk dari vendor -->
    <div class="print-section">
        <div class="print-header">
            <h1>LAPORAN PEMBELIAN SUPPLIER &amp; BARANG MASUK</h1>
            <p>Periode: <?= $bln_label ?> &nbsp;|&nbsp; <?= htmlspecialchars($nama_toko) ?></p>
        </div>
        <table class="print-tbl">
            <thead><tr>
                <th>No. Nota</th>
                <th>Tanggal</th>
                <th>Nama Barang</th>
                <th>Vendor / Supplier</th>
                <th class="c">Qty</th>
                <th class="r">Harga Beli/pcs</th>
                <th class="r">Total Pembelian</th>
            </tr></thead>
            <tbody>
                <?php $total_beli = 0;
                $q_masuk_print->data_seek(0);
                while ($row = $q_masuk_print->fetch_assoc()):
                    $total_beli += $row['total'];
                ?>
                <tr>
                    <td class="mono-print"><?= htmlspecialchars($row['no_nota']?:'—') ?></td>
                    <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                    <td><?= htmlspecialchars($row['nama_barang']?:$row['kode_barang']) ?></td>
                    <td><?= htmlspecialchars($row['vendor']) ?></td>
                    <td class="c mono-print"><?= $row['qty'] ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['harga_beli'],0,',','.') ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['total'],0,',','.') ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot><tr>
                <td colspan="6"><strong>TOTAL PEMBELIAN</strong></td>
                <td class="r mono-print"><strong>Rp <?= number_format($total_beli,0,',','.') ?></strong></td>
            </tr></tfoot>
        </table>
    </div>

    <!-- HALAMAN 3: Stok barang saat ini -->
    <div class="print-section">
        <div class="print-header">
            <h1>KARTU STOK BARANG — KONDISI SAAT INI</h1>
            <p>Dicetak: <?= date('d/m/Y H:i:s') ?> &nbsp;|&nbsp; <?= htmlspecialchars($nama_toko) ?></p>
        </div>
        <table class="print-tbl">
            <thead><tr>
                <th>Kode SKU</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th class="c">Stok Saat Ini</th>
                <th class="c">Min. Stok</th>
                <th class="c">Status</th>
                <th class="r">Harga Jual</th>
            </tr></thead>
            <tbody>
                <?php
                $q_stok_print->data_seek(0);
                while ($row = $q_stok_print->fetch_assoc()):
                    $kritis = $row['stok'] <= $row['min_stok'];
                ?>
                <tr>
                    <td class="mono-print"><?= htmlspecialchars($row['kode']) ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['kategori']) ?></td>
                    <td class="c mono-print" style="<?= $kritis ? 'color:red;font-weight:700' : '' ?>"><?= $row['stok'] ?> unit</td>
                    <td class="c mono-print"><?= $row['min_stok'] ?> unit</td>
                    <td class="c"><?= $row['aktif'] ? ($kritis ? '⚠ KRITIS' : '✔ AMAN') : 'Nonaktif' ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['harga'],0,',','.') ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- HALAMAN 4: Rekap pemasukan & pengeluaran bulanan per barang -->
    <div class="print-section">
        <div class="print-header">
            <h1>REKAP PEMASUKAN &amp; PENGELUARAN — <?= strtoupper($bln_label) ?></h1>
            <p><?= htmlspecialchars($nama_toko) ?></p>
        </div>
        <table class="print-tbl">
            <thead><tr>
                <th>SKU</th>
                <th>Nama Barang</th>
                <th class="c">Qty Masuk</th>
                <th class="r">Nilai Beli</th>
                <th class="c">Qty Keluar</th>
                <th class="r">Nilai Jual</th>
                <th class="r">Selisih</th>
            </tr></thead>
            <tbody>
                <?php
                $tot_beli2 = 0; $tot_jual2 = 0;
                $q_rekap->data_seek(0);
                while ($row = $q_rekap->fetch_assoc()):
                    $selisih = $row['nilai_keluar'] - $row['nilai_masuk'];
                    $tot_beli2 += $row['nilai_masuk'];
                    $tot_jual2 += $row['nilai_keluar'];
                ?>
                <tr>
                    <td class="mono-print" style="font-size:10px"><?= $row['kode_barang'] ?></td>
                    <td><?= htmlspecialchars($row['nama_barang']?:$row['kode_barang']) ?></td>
                    <td class="c mono-print"><?= $row['qty_masuk'] ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['nilai_masuk'],0,',','.') ?></td>
                    <td class="c mono-print"><?= $row['qty_keluar'] ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['nilai_keluar'],0,',','.') ?></td>
                    <td class="r mono-print" style="<?= $selisih >= 0 ? 'color:green' : 'color:red' ?>">
                        Rp <?= number_format($selisih,0,',','.') ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot><tr>
                <td colspan="3"><strong>TOTAL</strong></td>
                <td class="r mono-print"><strong>Rp <?= number_format($tot_beli2,0,',','.') ?></strong></td>
                <td></td>
                <td class="r mono-print"><strong>Rp <?= number_format($tot_jual2,0,',','.') ?></strong></td>
                <td class="r mono-print" style="<?= ($tot_jual2-$tot_beli2)>=0?'color:green':'color:red' ?>">
                    <strong>Rp <?= number_format($tot_jual2-$tot_beli2,0,',','.') ?></strong>
                </td>
            </tr></tfoot>
        </table>
    </div>

    <!-- HALAMAN 5: Transaksi harian -->
    <div class="print-section">
        <div class="print-header">
            <h1>REKAPITULASI TRANSAKSI HARIAN — <?= strtoupper($bln_label) ?></h1>
            <p><?= htmlspecialchars($nama_toko) ?></p>
        </div>
        <table class="print-tbl">
            <thead><tr>
                <th>Tanggal</th>
                <th class="c">Jumlah Nota</th>
                <th class="r">Total Penjualan</th>
                <th class="r">Total Pembelian</th>
                <th class="r">Net Hari Ini</th>
            </tr></thead>
            <tbody>
                <?php
                $tot_jual_h=0; $tot_beli_h=0;
                $q_harian->data_seek(0);
                while ($row = $q_harian->fetch_assoc()):
                    $tot_jual_h += $row['omset'];
                    $tot_beli_h += $row['pembelian'];
                    $net = $row['omset'] - $row['pembelian'];
                ?>
                <tr>
                    <td><?= date('d/m/Y (D)', strtotime($row['tgl'])) ?></td>
                    <td class="c mono-print"><?= $row['nota'] ?> nota</td>
                    <td class="r mono-print">Rp <?= number_format($row['omset'],0,',','.') ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['pembelian'],0,',','.') ?></td>
                    <td class="r mono-print" style="<?= $net>=0?'color:green':'color:red' ?>">Rp <?= number_format($net,0,',','.') ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot><tr>
                <td><strong>TOTAL <?= strtoupper($bln_label) ?></strong></td>
                <td></td>
                <td class="r mono-print"><strong>Rp <?= number_format($tot_jual_h,0,',','.') ?></strong></td>
                <td class="r mono-print"><strong>Rp <?= number_format($tot_beli_h,0,',','.') ?></strong></td>
                <td class="r mono-print" style="<?= ($tot_jual_h-$tot_beli_h)>=0?'color:green':'color:red' ?>">
                    <strong>Rp <?= number_format($tot_jual_h-$tot_beli_h,0,',','.') ?></strong>
                </td>
            </tr></tfoot>
        </table>

        <!-- Kolom tanda tangan -->
        <div class="print-ttd">
            <div class="print-ttd-box">
                <div class="print-ttd-line">Petugas Gudang / Kasir</div>
            </div>
            <div class="print-ttd-box">
                <div class="print-ttd-line">Pemilik Toko — <?= htmlspecialchars($nama_toko) ?></div>
            </div>
        </div>
    </div>

</div><!-- end print-only -->

<?php
// ==============================================================
// OWNER — Pengaturan Toko
// ==============================================================
elseif (!$is_admin && $view == 'pengaturan'): ?>

<div class="card" style="max-width:560px;">
    <div class="card-header">
        <div>
            <div class="card-title">Pengaturan Toko</div>
            <div class="card-sub">Ubah nama, alamat, dan jam operasional toko</div>
        </div>
    </div>
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Nama Toko</label>
            <input type="text" name="nama_toko" class="form-input"
                   value="<?= htmlspecialchars($nama_toko) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Alamat Toko</label>
            <input type="text" name="alamat_toko" class="form-input"
                   value="<?= htmlspecialchars($alamat_toko) ?>">
        </div>
        <hr class="divider">
        <div style="font-size:13px; font-weight:700; color:var(--slate-700); margin-bottom:12px;">
            Jam Operasional (menentukan status OPEN / CLOSED di header)
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label">Jam Buka</label>
                <input type="time" name="jam_buka" class="form-input"
                       value="<?= htmlspecialchars($jam_buka) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Jam Tutup</label>
                <input type="time" name="jam_tutup" class="form-input"
                       value="<?= htmlspecialchars($jam_tutup) ?>" required>
            </div>
        </div>
        <div style="background:var(--amber-50); border:1px solid var(--amber-500); border-radius:8px; padding:10px 14px; font-size:12px; color:var(--amber-600); margin-bottom:16px;">
            Status sekarang:
            <strong><?= $toko_buka ? '● OPEN' : '● CLOSED' ?></strong>
            (<?= date('H:i') ?> WIB — jam buka <?= $jam_buka ?> s/d <?= $jam_tutup ?>)
        </div>
        <button type="submit" name="simpan_setting" class="btn btn-amber">
            <span class="material-symbols-outlined">save</span> Simpan Pengaturan
        </button>
    </form>
</div>

<?php endif; // akhir semua view ?>

    </div><!-- end page-content -->
</div><!-- end main-wrap -->

<?php endif; // akhir login check ?>

<!-- Jam real-time di topbar -->
<script>
var hariID = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
var bulanID = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

function updateJam() {
    var n   = new Date();
    var hh  = String(n.getHours()).padStart(2,'0');
    var mm  = String(n.getMinutes()).padStart(2,'0');
    var ss  = String(n.getSeconds()).padStart(2,'0');

    var elHM = document.getElementById('jamHM');
    var elS  = document.getElementById('jamS');
    if (elHM) elHM.textContent = hh + ':' + mm;
    if (elS)  elS.textContent  = ':' + ss + ' WIB';
}
setInterval(updateJam, 1000);
</script>

</body>
</html>
