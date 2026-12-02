<?php
// ================================================================
// db.php — Koneksi & Setup Database
// Toko Sedjati Elektronik
// ================================================================

require_once 'koneksi.php';


// ================================================================
// BUAT TABEL — kalau belum ada
// ================================================================

// Tabel pengguna (login)
$koneksi->query("CREATE TABLE IF NOT EXISTS users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50)  NOT NULL,
    password VARCHAR(100) NOT NULL,
    role     VARCHAR(20)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
// ================================================================
// BUAT TABEL — kalau belum ada
// ================================================================

// Tabel pengguna (login)
$koneksi->query("CREATE TABLE IF NOT EXISTS users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50)  NOT NULL,
    password VARCHAR(100) NOT NULL,
    role     VARCHAR(20)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Tabel katalog barang
// kolom 'aktif': 1 = dijual aktif, 0 = dinonaktifkan (soft delete)
$koneksi->query("CREATE TABLE IF NOT EXISTS barang (
    kode     VARCHAR(20)  PRIMARY KEY,
    nama     VARCHAR(150) NOT NULL,
    kategori VARCHAR(60)  NOT NULL,
    harga    INT          NOT NULL DEFAULT 0,
    stok     INT          NOT NULL DEFAULT 0,
    min_stok INT          NOT NULL DEFAULT 5,
    aktif    TINYINT      NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Tabel semua transaksi (barang masuk & keluar)
// kolom 'nama_barang' disimpan permanen agar riwayat tetap terbaca
// meski barang di tabel barang dihapus/dinonaktifkan
$koneksi->query("CREATE TABLE IF NOT EXISTS penjualan (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    no_nota        VARCHAR(20)  NOT NULL DEFAULT '',
    kode_barang    VARCHAR(20)  NOT NULL,
    nama_barang    VARCHAR(150) NOT NULL DEFAULT '',
    qty            INT          NOT NULL DEFAULT 0,
    total          BIGINT       NOT NULL DEFAULT 0,
    tipe_transaksi VARCHAR(20)  NOT NULL DEFAULT 'keluar',
    tanggal        DATETIME     NOT NULL,
    vendor         VARCHAR(150)          DEFAULT '-',
    harga_beli     INT                   DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Tabel header nota penjualan (1 nota bisa berisi banyak item)
// Setiap nota penjualan kasir punya 1 baris di sini
$koneksi->query("CREATE TABLE IF NOT EXISTS nota (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    no_nota     VARCHAR(20)  NOT NULL UNIQUE,
    tanggal     DATETIME     NOT NULL,
    deskripsi   VARCHAR(255)          DEFAULT '',
    total_nota  BIGINT       NOT NULL DEFAULT 0,
    jml_item    INT          NOT NULL DEFAULT 0,
    dibuat_oleh VARCHAR(50)           DEFAULT 'karyawan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");


// ================================================================
// MIGRASI — tambah kolom baru kalau tabel sudah ada sebelumnya
// ================================================================

// Tambah kolom 'aktif' di tabel barang kalau belum ada
$cek_aktif = $koneksi->query("SHOW COLUMNS FROM barang LIKE 'aktif'");
if ($cek_aktif->num_rows == 0) {
    $koneksi->query("ALTER TABLE barang ADD COLUMN aktif TINYINT NOT NULL DEFAULT 1");
}

// Tambah kolom 'nama_barang' di tabel penjualan kalau belum ada
$cek_nama = $koneksi->query("SHOW COLUMNS FROM penjualan LIKE 'nama_barang'");
if ($cek_nama->num_rows == 0) {
    $koneksi->query("ALTER TABLE penjualan ADD COLUMN nama_barang VARCHAR(150) NOT NULL DEFAULT '' AFTER kode_barang");
    // Isi nama dari tabel barang untuk data lama
    $koneksi->query("UPDATE penjualan p
                     JOIN barang b ON p.kode_barang = b.kode
                     SET p.nama_barang = b.nama
                     WHERE p.nama_barang = ''");
}


// ================================================================
// DATA AWAL — hanya diisi sekali saat tabel masih kosong
// ================================================================

$cek_user = $koneksi->query("SELECT id FROM users LIMIT 1");
if ($cek_user->num_rows == 0) {

    // ---- Akun Login ----
    $koneksi->query("INSERT INTO users (username, password, role) VALUES
        ('karyawan', 'kasir123', 'admin'),
        ('bos',      'bos123',   'owner')
    ");

    // ---- Katalog Barang ----

    // Lampu berbagai merk & jenis
    $koneksi->query("INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
        ('LMP-001', 'Lampu Philips LED 5W Putih',           'Lampu & Penerangan',  18000,  80, 20, 1),
        ('LMP-002', 'Lampu Philips LED 5W Kuning',          'Lampu & Penerangan',  18000,  75, 20, 1),
        ('LMP-003', 'Lampu Philips LED 12W Putih',          'Lampu & Penerangan',  38000,  55, 15, 1),
        ('LMP-004', 'Lampu Philips LED 12W Kuning',         'Lampu & Penerangan',  38000,  50, 15, 1),
        ('LMP-005', 'Lampu Osram LED 9W Putih',             'Lampu & Penerangan',  32000,  40, 12, 1),
        ('LMP-006', 'Lampu Osram LED 9W Kuning',            'Lampu & Penerangan',  32000,  38, 12, 1),
        ('LMP-007', 'Lampu Panasonic LED 8W Daylight',      'Lampu & Penerangan',  29000,  45, 15, 1),
        ('LMP-008', 'Lampu Panasonic LED 8W Warm White',    'Lampu & Penerangan',  29000,  42, 15, 1),
        ('LMP-009', 'Lampu Hannochs LED 7W Putih',          'Lampu & Penerangan',  15000,  60, 20, 1),
        ('LMP-010', 'Lampu Hannochs LED 7W Kuning',         'Lampu & Penerangan',  15000,  58, 20, 1),
        ('LMP-011', 'Lampu Kedaton LED 5W Putih',           'Lampu & Penerangan',  10000,  90, 25, 1),
        ('LMP-012', 'Lampu Downlight Philips 7W Kotak',     'Lampu & Penerangan',  85000,  15,  5, 1),
        ('LMP-013', 'Lampu Downlight Osram 9W Bulat',       'Lampu & Penerangan',  95000,  12,  5, 1),
        ('LMP-014', 'Lampu TL Neon 36W Philips',            'Lampu & Penerangan',  45000,  25,  8, 1),
        ('LMP-015', 'Lampu Emergency Panaromics 10W',       'Lampu & Penerangan', 185000,   6,  2, 1),
        ('LMP-016', 'Lampu Bohlam Pijar 25W',               'Lampu & Penerangan',   5000,  50, 15, 1)
    ");

    // Kabel
    $koneksi->query("INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
        ('KBL-001', 'Kabel Eterna NYM 2x1.5 (50M)',         'Kabel',  295000, 20,  5, 1),
        ('KBL-002', 'Kabel Eterna NYM 3x2.5 (50M)',         'Kabel',  650000,  6,  2, 1),
        ('KBL-003', 'Kabel Supreme NYA 1.5 (100M) Merah',   'Kabel',  180000, 10,  3, 1),
        ('KBL-004', 'Kabel Supreme NYA 1.5 (100M) Hitam',   'Kabel',  180000, 10,  3, 1),
        ('KBL-005', 'Kabel Supreme NYA 2.5 (100M)',         'Kabel',  280000,  8,  3, 1),
        ('KBL-006', 'Kabel Roll Uticon 5M 3 Lubang',        'Kabel',   78000, 22,  6, 1),
        ('KBL-007', 'Kabel Roll Uticon 10M 3 Lubang',       'Kabel',  145000, 15,  5, 1),
        ('KBL-008', 'Kabel Roll Broco 5M 4 Lubang',         'Kabel',   95000, 18,  6, 1),
        ('KBL-009', 'Kabel HDMI 1.5M Gold v2.0',            'Kabel',   35000, 30,  8, 1),
        ('KBL-010', 'Kabel HDMI 3M Gold v2.0',              'Kabel',   55000, 25,  8, 1),
        ('KBL-011', 'Isolasi Bakar Nitto 3M Hitam',         'Kabel',    8500, 80, 25, 1),
        ('KBL-012', 'Isolasi PVC Hitam 10M',                'Kabel',    5000, 90, 30, 1),
        ('KBL-013', 'Isolasi PVC Warna-warni 10M',          'Kabel',    6000, 70, 25, 1)
    ");

    // Colokan & Saklar
    $koneksi->query("INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
        ('SKT-001', 'Stop Kontak Broco Arde 2 Lubang',      'Colokan & Saklar',  25000, 35, 10, 1),
        ('SKT-002', 'Stop Kontak Broco Arde 4 Lubang',      'Colokan & Saklar',  65000, 18,  8, 1),
        ('SKT-003', 'Stop Kontak Panasonic Wide 2 Lubang',  'Colokan & Saklar',  32000, 28, 10, 1),
        ('SKT-004', 'Stop Kontak Panasonic Wide 3 Lubang',  'Colokan & Saklar',  55000, 20,  8, 1),
        ('SKT-005', 'Steker T Broco 3 Lubang',              'Colokan & Saklar',  18000, 50, 15, 1),
        ('SKT-006', 'Steker T Maspion 3 Lubang',            'Colokan & Saklar',  15000, 60, 15, 1),
        ('SKT-007', 'Saklar Tunggal Panasonic Wide',        'Colokan & Saklar',  22500, 32,  8, 1),
        ('SKT-008', 'Saklar Seri 2 Tombol Panasonic',       'Colokan & Saklar',  35000, 20,  8, 1),
        ('SKT-009', 'Saklar Tunggal Broco Elegant',         'Colokan & Saklar',  18000, 40, 10, 1),
        ('SKT-010', 'Steker Bulat 2 Pin Panasonic',         'Colokan & Saklar',   8500, 55, 15, 1)
    ");

    // Fitting & Aksesori
    $koneksi->query("INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
        ('FIT-001', 'Fitting Gantung E27 Broco',            'Fitting & Aksesori',  12500, 45, 10, 1),
        ('FIT-002', 'Fitting Tanam E27 Broco',              'Fitting & Aksesori',  15000, 40, 10, 1),
        ('FIT-003', 'Fitting Gantung E27 Panasonic',        'Fitting & Aksesori',  18000, 30,  8, 1),
        ('FIT-004', 'Armatur TL 2x36W Rangka Lampu',        'Fitting & Aksesori', 120000,  8,  3, 1),
        ('FIT-005', 'Pipa PVC Conduit 5/8 (3M)',            'Fitting & Aksesori',  18000, 55, 15, 1),
        ('FIT-006', 'Pipa PVC Conduit 3/4 (3M)',            'Fitting & Aksesori',  22000, 45, 12, 1),
        ('FIT-007', 'Klem Pipa 5/8 isi 100 pcs',           'Fitting & Aksesori',  12000, 30, 10, 1),
        ('FIT-008', 'Kotak Sambung T-Dos Broco',            'Fitting & Aksesori',   5500, 60, 20, 1),
        ('FIT-009', 'Terminal Box 5 Strip Broco',           'Fitting & Aksesori',  35000, 25,  8, 1)
    ");

    // Panel & MCB
    $koneksi->query("INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
        ('MCB-001', 'MCB 6A Schneider 1 Phase',             'Panel & MCB',  115000,  6,  2, 1),
        ('MCB-002', 'MCB 10A Schneider 1 Phase',            'Panel & MCB',  125000,  8,  4, 1),
        ('MCB-003', 'MCB 16A Schneider 1 Phase',            'Panel & MCB',  135000,  6,  4, 1),
        ('MCB-004', 'Box Panel Listrik 4 Group',            'Panel & MCB',  185000,  4,  2, 1),
        ('MCB-005', 'Timer Listrik Digital Theben',         'Panel & MCB',  250000,  3,  2, 1),
        ('MCB-006', 'Sekring Fuse 2A isi 10',               'Panel & MCB',    9000, 30, 10, 1)
    ");
}

// Tambah kolom no_nota kalau belum ada
$cek_nota = $koneksi->query("SHOW COLUMNS FROM penjualan LIKE 'no_nota'");
if ($cek_nota->num_rows == 0) {
    $koneksi->query("ALTER TABLE penjualan ADD COLUMN no_nota VARCHAR(20) DEFAULT '' AFTER id");
}

// Tabel pengaturan toko (jam operasional, nama toko, dll)
$koneksi->query("CREATE TABLE IF NOT EXISTS pengaturan (
    kunci VARCHAR(60) PRIMARY KEY,
    nilai VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Isi pengaturan default kalau kosong
$cek_setting = $koneksi->query("SELECT kunci FROM pengaturan LIMIT 1");
if ($cek_setting->num_rows == 0) {
    $koneksi->query("INSERT INTO pengaturan (kunci, nilai) VALUES
        ('jam_buka',   '08:00'),
        ('jam_tutup',  '21:00'),
        ('nama_toko',  'Toko Sedjati Elektronik'),
        ('alamat_toko','Jl. Raya Elektronik No. 1')
    ");
}

// ---- Fungsi buat nomor nota otomatis ----
// Format: POS-00001 (penjualan) atau STK-00001 (stok masuk)
function buatNomorNota($koneksi, $tipe) {
    $prefix = $tipe == 'keluar' ? 'POS' : 'STK';
    $q = $koneksi->query("SELECT no_nota FROM penjualan WHERE no_nota LIKE '$prefix-%' ORDER BY id DESC LIMIT 1");
    if ($q->num_rows > 0) {
        $row  = $q->fetch_assoc();
        $angka = (int) substr($row['no_nota'], 4);
        return $prefix . '-' . str_pad($angka + 1, 5, '0', STR_PAD_LEFT);
    }
    return $prefix . '-00001';
}

// ---- Data dummy transaksi (hanya sekali) ----
$cek_dummy = $koneksi->query("SELECT id FROM penjualan LIMIT 1");
if ($cek_dummy->num_rows == 0) {

    // Helper: buat nota header + item-itemnya sekaligus
    // $items = array( array(kode, nama, qty), ... )
    // $tipe  = 'keluar' atau 'masuk'
    function insertNota($koneksi, $no_nota, $tgl, $items, $tipe, $deskripsi = '', $vendor = '-', $harga_beli = 0) {
        $total_nota = 0;
        $rows_detail = [];

        foreach ($items as $item) {
            $kode = $item[0]; $nama = $item[1]; $qty = $item[2];
            if ($tipe == 'keluar') {
                $q = $koneksi->query("SELECT harga FROM barang WHERE kode='$kode' LIMIT 1");
                $brg = $q ? $q->fetch_assoc() : null;
                $harga_satuan = $brg ? $brg['harga'] : 0;
                $total_item   = $harga_satuan * $qty;
            } else {
                $total_item = $harga_beli * $qty;
            }
            $total_nota += $total_item;
            $rows_detail[] = [$kode, $nama, $qty, $total_item];

            // Update stok
            if ($tipe == 'keluar') {
                $koneksi->query("UPDATE barang SET stok = stok - $qty WHERE kode='$kode'");
            } else {
                $koneksi->query("UPDATE barang SET stok = stok + $qty WHERE kode='$kode'");
            }
        }

        $jml_item = count($rows_detail);

        // Insert header nota (hanya untuk penjualan keluar)
        if ($tipe == 'keluar') {
            $desc  = $koneksi->real_escape_string($deskripsi);
            $user  = 'karyawan';
            $koneksi->query("INSERT IGNORE INTO nota (no_nota, tanggal, deskripsi, total_nota, jml_item, dibuat_oleh)
                             VALUES ('$no_nota', '$tgl', '$desc', $total_nota, $jml_item, '$user')");
        }

        // Insert detail item
        $stmt = $koneksi->prepare("INSERT INTO penjualan (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal, vendor, harga_beli) VALUES (?,?,?,?,?,?,?,?,?)");
        foreach ($rows_detail as $r) {
            $stmt->bind_param("sssiisssi", $no_nota, $r[0], $r[1], $r[2], $r[3], $tipe, $tgl, $vendor, $harga_beli);
            $stmt->execute();
        }
        $stmt->close();
    }

    // ================================================================
    // BARANG MASUK DARI SUPPLIER
    // ================================================================
    $masuk_items = [
        ['STK-00001', date('Y-m-d H:i:s',strtotime('-12 days')), [['LMP-001','Lampu Philips LED 5W Putih',20]], 'PT. Philips Jaya Abadi', 14000],
        ['STK-00002', date('Y-m-d H:i:s',strtotime('-11 days')), [['LMP-003','Lampu Philips LED 12W Putih',25]], 'PT. Philips Jaya Abadi', 30000],
        ['STK-00003', date('Y-m-d H:i:s',strtotime('-10 days')), [['KBL-001','Kabel Eterna NYM 2x1.5 (50M)',8]], 'PT. Eterna Kabel Indo', 240000],
        ['STK-00004', date('Y-m-d H:i:s',strtotime('-9 days')),  [['SKT-002','Stop Kontak Broco Arde 4 Lubang',12]], 'PT. Broco Components Indonesia', 52000],
        ['STK-00005', date('Y-m-d H:i:s',strtotime('-8 days')),  [['KBL-006','Kabel Roll Uticon 5M 3 Lubang',15]], 'PT. Uticon Utama', 63000],
        ['STK-00006', date('Y-m-d H:i:s',strtotime('-7 days')),  [['KBL-011','Isolasi Bakar Nitto 3M Hitam',40]], 'Toko Grosir Bintang Jaya', 7000],
        ['STK-00007', date('Y-m-d H:i:s',strtotime('-5 days')),  [['LMP-012','Lampu Downlight Philips 7W Kotak',8]], 'PT. Philips Jaya Abadi', 70000],
        ['STK-00008', date('Y-m-d H:i:s',strtotime('-4 days')),  [['LMP-009','Lampu Hannochs LED 7W Putih',30]], 'CV. Hannochs Distributor', 12000],
        ['STK-00009', date('Y-m-d H:i:s',strtotime('-3 days')),  [['SKT-007','Saklar Tunggal Panasonic Wide',20]], 'PT. Panasonic Gobel Indonesia', 18000],
    ];
    foreach ($masuk_items as $m) {
        insertNota($koneksi, $m[0], $m[1], $m[2], 'masuk', '', $m[3], $m[4]);
    }

    // ================================================================
    // PENJUALAN — nota multi-item (simulasi pelanggan beli beberapa barang)
    // ================================================================

    // Nota 10 hari lalu — 2 pelanggan
    insertNota($koneksi, 'POS-00001', date('Y-m-d H:i:s',strtotime('-10 days 09:30:00')),
        [['LMP-001','Lampu Philips LED 5W Putih',3], ['KBL-012','Isolasi PVC Hitam 10M',5]],
        'keluar', 'Pelanggan umum - beli lampu + isolasi');

    insertNota($koneksi, 'POS-00002', date('Y-m-d H:i:s',strtotime('-10 days 14:30:00')),
        [['LMP-003','Lampu Philips LED 12W Putih',5], ['SKT-007','Saklar Tunggal Panasonic Wide',2], ['FIT-001','Fitting Gantung E27 Broco',4]],
        'keluar', 'Renovasi rumah - lampu + saklar + fitting');

    // Nota 9 hari lalu
    insertNota($koneksi, 'POS-00003', date('Y-m-d H:i:s',strtotime('-9 days 09:15:00')),
        [['SKT-007','Saklar Tunggal Panasonic Wide',4], ['SKT-002','Stop Kontak Broco Arde 4 Lubang',2]],
        'keluar', 'Pasang instalasi baru');

    insertNota($koneksi, 'POS-00004', date('Y-m-d H:i:s',strtotime('-9 days 14:45:00')),
        [['KBL-012','Isolasi PVC Hitam 10M',8], ['KBL-011','Isolasi Bakar Nitto 3M Hitam',3]],
        'keluar', 'Beli isolasi berbagai jenis');

    // Nota 8 hari lalu
    insertNota($koneksi, 'POS-00005', date('Y-m-d H:i:s',strtotime('-8 days 10:00:00')),
        [['KBL-001','Kabel Eterna NYM 2x1.5 (50M)',1], ['FIT-005','Pipa PVC Conduit 5/8 (3M)',4], ['FIT-007','Klem Pipa 5/8 (isi 100 pcs)',2]],
        'keluar', 'Proyek instalasi listrik - kabel + pipa + klem');

    insertNota($koneksi, 'POS-00006', date('Y-m-d H:i:s',strtotime('-8 days 13:30:00')),
        [['LMP-009','Lampu Hannochs LED 7W Putih',6], ['LMP-011','Lampu Kedaton LED 5W Putih',10]],
        'keluar', 'Grosir lampu murah');

    // Nota 7 hari lalu
    insertNota($koneksi, 'POS-00007', date('Y-m-d H:i:s',strtotime('-7 days 11:00:00')),
        [['LMP-003','Lampu Philips LED 12W Putih',8], ['LMP-005','Lampu Osram LED 9W Putih',2], ['FIT-002','Fitting Tanam E27 Broco',3]],
        'keluar', 'Pasang lampu kamar - beli 3 jenis');

    insertNota($koneksi, 'POS-00008', date('Y-m-d H:i:s',strtotime('-7 days 15:30:00')),
        [['FIT-008','Kotak Sambung T-Dos Broco',10], ['FIT-005','Pipa PVC Conduit 5/8 (3M)',4]],
        'keluar', 'Perlengkapan instalasi');

    // Nota 6 hari lalu
    insertNota($koneksi, 'POS-00009', date('Y-m-d H:i:s',strtotime('-6 days 09:30:00')),
        [['KBL-006','Kabel Roll Uticon 5M 3 Lubang',2], ['LMP-012','Lampu Downlight Philips 7W Kotak',2], ['SKT-004','Stop Kontak Panasonic Wide 3 Lubang',1]],
        'keluar', 'Pasang downlight ruang tamu');

    insertNota($koneksi, 'POS-00010', date('Y-m-d H:i:s',strtotime('-6 days 14:00:00')),
        [['LMP-011','Lampu Kedaton LED 5W Putih',15], ['KBL-012','Isolasi PVC Hitam 10M',6], ['KBL-013','Isolasi PVC Warna-warni 10M',4]],
        'keluar', 'Belanja bulanan kontraktor');

    // Nota 5 hari lalu
    insertNota($koneksi, 'POS-00011', date('Y-m-d H:i:s',strtotime('-5 days 10:00:00')),
        [['SKT-005','Steker T Broco 3 Lubang',12], ['SKT-010','Steker Bulat 2 Pin Panasonic',5]],
        'keluar', 'Beli steker berbagai jenis');

    insertNota($koneksi, 'POS-00012', date('Y-m-d H:i:s',strtotime('-5 days 13:30:00')),
        [['LMP-004','Lampu Philips LED 12W Kuning',4], ['LMP-007','Lampu Panasonic LED 8W Daylight',3], ['FIT-003','Fitting Gantung E27 Panasonic',3]],
        'keluar', 'Lampu kuning untuk teras + fitting');

    // Nota 4 hari lalu
    insertNota($koneksi, 'POS-00013', date('Y-m-d H:i:s',strtotime('-4 days 10:30:00')),
        [['LMP-009','Lampu Hannochs LED 7W Putih',6], ['SKT-003','Stop Kontak Panasonic Wide 2 Lubang',2], ['KBL-009','Kabel HDMI 1.5M Gold v2.0',1]],
        'keluar', 'Pasang lampu + stop kontak kamar');

    insertNota($koneksi, 'POS-00014', date('Y-m-d H:i:s',strtotime('-4 days 14:00:00')),
        [['KBL-001','Kabel Eterna NYM 2x1.5 (50M)',1], ['FIT-009','Terminal Box 5 Strip Broco',2], ['PRK-001','Tespen Listrik Obeng Tekiro',1]],
        'keluar', 'Proyek kecil + beli tespen');

    // Nota 3 hari lalu
    insertNota($koneksi, 'POS-00015', date('Y-m-d H:i:s',strtotime('-3 days 09:00:00')),
        [['LMP-001','Lampu Philips LED 5W Putih',6], ['LMP-002','Lampu Philips LED 5W Kuning',4], ['FIT-001','Fitting Gantung E27 Broco',5]],
        'keluar', 'Pasang lampu seluruh rumah');

    insertNota($koneksi, 'POS-00016', date('Y-m-d H:i:s',strtotime('-3 days 14:00:00')),
        [['SKT-008','Saklar Seri 2 Tombol Panasonic',2], ['SKT-001','Stop Kontak Broco Arde 2 Lubang',3]],
        'keluar', 'Saklar + stop kontak');

    // Nota 2 hari lalu
    insertNota($koneksi, 'POS-00017', date('Y-m-d H:i:s',strtotime('-2 days 09:15:00')),
        [['LMP-003','Lampu Philips LED 12W Putih',6], ['LMP-010','Lampu Hannochs LED 7W Kuning',5], ['FIT-002','Fitting Tanam E27 Broco',4]],
        'keluar', 'Renovasi kost - lampu + fitting');

    insertNota($koneksi, 'POS-00018', date('Y-m-d H:i:s',strtotime('-2 days 14:30:00')),
        [['KBL-010','Kabel HDMI 3M Gold v2.0',2], ['PRK-002','Tespen Non-Kontak (Voltage Detector LED)',1]],
        'keluar', 'Kabel HDMI TV + tespen');

    // Nota kemarin
    insertNota($koneksi, 'POS-00019', date('Y-m-d H:i:s',strtotime('-1 days 09:00:00')),
        [['KBL-001','Kabel Eterna NYM 2x1.5 (50M)',1], ['LMP-011','Lampu Kedaton LED 5W Putih',15], ['KBL-012','Isolasi PVC Hitam 10M',5]],
        'keluar', 'Proyek pasang listrik baru');

    insertNota($koneksi, 'POS-00020', date('Y-m-d H:i:s',strtotime('-1 days 14:00:00')),
        [['SKT-007','Saklar Tunggal Panasonic Wide',5], ['SKT-009','Saklar Tunggal Broco Elegant',3], ['FIT-022','Cable Ties Hitam 20cm (Isi 100 pcs)',2]],
        'keluar', 'Pasang saklar + cable ties');

    // Nota hari ini
    insertNota($koneksi, 'POS-00021', date('Y-m-d H:i:s',strtotime('today 09:00:00')),
        [['LMP-003','Lampu Philips LED 12W Putih',4], ['LMP-001','Lampu Philips LED 5W Putih',3]],
        'keluar', 'Lampu Philips berbagai watt');

    insertNota($koneksi, 'POS-00022', date('Y-m-d H:i:s',strtotime('today 10:30:00')),
        [['SKT-002','Stop Kontak Broco Arde 4 Lubang',2], ['FIT-001','Fitting Gantung E27 Broco',4], ['KBL-012','Isolasi PVC Hitam 10M',5]],
        'keluar', 'Perlengkapan instalasi komplit');

    insertNota($koneksi, 'POS-00023', date('Y-m-d H:i:s',strtotime('today 13:30:00')),
        [['LMP-022','Lampu TL LED Tube 18W 120cm Philips',2], ['FIT-016','Inbow Dus (Mangkok Tanam) Hitam Tebal',20], ['PRK-001','Tespen Listrik Obeng Tekiro',2]],
        'keluar', 'Lampu TL + aksesoris instalasi');
}

// ================================================================
// TAMBAH BARANG BARU (INSERT IGNORE — aman, skip kalau sudah ada)
// ================================================================

// Lampu tambahan LMP-017 s/d LMP-022
$koneksi->query("INSERT IGNORE INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
    ('LMP-017', 'Lampu Sorot LED Floodlight 20W Putih IP65',      'Lampu & Penerangan',  75000, 10, 3, 1),
    ('LMP-018', 'Lampu Sorot LED Floodlight 50W Putih IP65',      'Lampu & Penerangan', 145000,  4, 3, 1),
    ('LMP-019', 'LED Strip Selang SMD 5050 Putih (5 Meter)',      'Lampu & Penerangan',  65000, 14, 4, 1),
    ('LMP-020', 'LED Strip Selang SMD 5050 Warm White (5 Meter)', 'Lampu & Penerangan',  65000,  2, 4, 1),
    ('LMP-021', 'Lampu Sensor Cahaya (Photo Sensor) 9W Philips',  'Lampu & Penerangan',  48000, 18, 5, 1),
    ('LMP-022', 'Lampu TL LED Tube 18W 120cm Philips Ecofit',     'Lampu & Penerangan',  42000, 24, 6, 1)
");

// Kabel tambahan KBL-014 s/d KBL-019
$koneksi->query("INSERT IGNORE INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
    ('KBL-014', 'Kabel Eterna NYM 2x2.5 (50M)',                'Kabel', 435000,  8, 3, 1),
    ('KBL-015', 'Kabel Eterna NYM 3x1.5 (50M)',                'Kabel', 390000,  9, 3, 1),
    ('KBL-016', 'Kabel Tanam NYY Eterna 2x1.5 (50M)',          'Kabel', 410000,  5, 2, 1),
    ('KBL-017', 'Kabel Tanam NYY Eterna 3x2.5 (50M)',          'Kabel', 780000,  2, 2, 1),
    ('KBL-018', 'Kabel Serabut NYMHY 2x0.75 (50M)',            'Kabel', 165000, 12, 4, 1),
    ('KBL-019', 'Kabel NYA 1.5 Kuning-Hijau Grounding (100M)', 'Kabel', 180000,  7, 2, 1)
");

// Colokan & Saklar tambahan SKT-011 s/d SKT-016
$koneksi->query("INSERT IGNORE INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
    ('SKT-011', 'Saklar Hotel / Tukar Tunggal Broco',           'Colokan & Saklar', 26000, 15, 5, 1),
    ('SKT-012', 'Stop Kontak + Saklar Tunggal Broco New Gee',   'Colokan & Saklar', 28000, 25, 8, 1),
    ('SKT-013', 'Stop Kontak AC Set (Kaki 3 + Steker) Broco',   'Colokan & Saklar', 58000, 14, 4, 1),
    ('SKT-014', 'Stop Kontak Outdoor Waterproof Broco',         'Colokan & Saklar', 62000,  6, 3, 1),
    ('SKT-015', 'Stop Kontak Antena TV Inbow Panasonic',        'Colokan & Saklar', 38000, 10, 3, 1),
    ('SKT-016', 'Saklar Dimmer Lampu Putar Panasonic',          'Colokan & Saklar', 75000,  0, 2, 1)
");

// Fitting tambahan FIT-016 s/d FIT-022
$koneksi->query("INSERT IGNORE INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
    ('FIT-016', 'Inbow Dus (Mangkok Tanam) Hitam Tebal',         'Fitting & Aksesori',  2500, 120, 30, 1),
    ('FIT-017', 'Outbow Dus (Mangkok Tempel) Broco',             'Fitting & Aksesori',  5000,  65, 20, 1),
    ('FIT-018', 'Elbow / Keni Pipa Conduit 20mm (5/8)',          'Fitting & Aksesori',  1500, 150, 40, 1),
    ('FIT-019', 'Sock Sambungan Pipa Conduit 20mm (5/8)',        'Fitting & Aksesori',  1000, 140, 40, 1),
    ('FIT-020', 'Fitting Plafon Tempel Segi Broco',              'Fitting & Aksesori', 11000,  45, 12, 1),
    ('FIT-021', 'Fitting Keramik E27 Tahan Panas',               'Fitting & Aksesori',  9500,  30, 10, 1),
    ('FIT-022', 'Cable Ties Hitam 20cm (Isi 100 pcs)',           'Fitting & Aksesori', 14000,  35, 10, 1)
");

// Panel & MCB tambahan FIT-010 s/d FIT-015 + PNL-001 s/d PNL-007
$koneksi->query("INSERT IGNORE INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
    ('FIT-010', 'MCB 6A Schneider 1 Phase',                     'Panel & MCB', 115000,  6,  2, 1),
    ('FIT-011', 'MCB 10A Schneider 1 Phase',                    'Panel & MCB', 125000,  8,  4, 1),
    ('FIT-012', 'MCB 16A Schneider 1 Phase',                    'Panel & MCB', 135000,  6,  4, 1),
    ('FIT-013', 'Box Panel Listrik 4 Group',                    'Panel & MCB', 185000,  4,  2, 1),
    ('FIT-014', 'Timer Listrik Digital Theben',                 'Panel & MCB', 250000,  3,  2, 1),
    ('FIT-015', 'Sekring / Fuse 2A (isi 10)',                   'Panel & MCB',   9000, 30, 10, 1),
    ('PNL-001', 'MCB 2A Schneider Domae 1 Phase',               'Panel & MCB',  68000, 10,  3, 1),
    ('PNL-002', 'MCB 4A Schneider Domae 1 Phase',               'Panel & MCB',  68000, 12,  4, 1),
    ('PNL-003', 'MCB 20A Schneider Domae 1 Phase',              'Panel & MCB',  75000,  4,  3, 1),
    ('PNL-004', 'ELCB / RCBO Schneider 16A 30mA (Anti Setrum)', 'Panel & MCB', 345000,  3,  2, 1),
    ('PNL-005', 'Box MCB Schneider Domae 8 Group Inbow',        'Panel & MCB', 175000,  3,  2, 1),
    ('PNL-006', 'Rel MCB / DIN Rail Aluminium (1 Meter)',       'Panel & MCB',  18000, 15,  5, 1),
    ('PNL-007', 'Sekring Batu Keramik 10A (Model Lama)',        'Panel & MCB',   7500,  0,  5, 0)
");

// Perkakas Listrik PRK-001 s/d PRK-005
$koneksi->query("INSERT IGNORE INTO barang (kode, nama, kategori, harga, stok, min_stok, aktif) VALUES
    ('PRK-001', 'Tespen Listrik Obeng Tekiro',              'Lainnya', 15000, 25, 8, 1),
    ('PRK-002', 'Tespen Non-Kontak (Voltage Detector LED)', 'Lainnya', 35000, 10, 3, 1),
    ('PRK-003', 'Tang Kombinasi 7 Inch Tekiro',             'Lainnya', 58000,  8, 3, 1),
    ('PRK-004', 'Tang Kupas Kabel (Wire Stripper)',         'Lainnya', 45000,  6, 2, 1),
    ('PRK-005', 'Multimeter Digital Mini DT-830B',          'Lainnya', 55000,  2, 3, 1)
");

// ================================================================
// DATA DUMMY TRANSAKSI UNTUK AI INSIGHT
// Dibuat bervariasi agar 3 panel AI terisi:
// - Barang super laku  → panel RESTOK
// - Barang tidak laku  → panel KURANGI STOK
// - Barang potensi     → panel PUSH PENJUALAN
// ================================================================

$cek_ai_dummy = $koneksi->query("SELECT id FROM penjualan WHERE no_nota = 'POS-00050' LIMIT 1");
if ($cek_ai_dummy->num_rows == 0) {

    $trx_ai = array(
        // === SUPER LAKU — masuk panel RESTOK ===
        array("LMP-003","Lampu Philips LED 12W Putih",          6, 38000*6,  "keluar", date('Y-m-d H:i:s',strtotime('-28 days 09:00:00')), "-", 0),
        array("LMP-003","Lampu Philips LED 12W Putih",          8, 38000*8,  "keluar", date('Y-m-d H:i:s',strtotime('-24 days 10:30:00')), "-", 0),
        array("LMP-003","Lampu Philips LED 12W Putih",          5, 38000*5,  "keluar", date('Y-m-d H:i:s',strtotime('-20 days 14:00:00')), "-", 0),
        array("LMP-003","Lampu Philips LED 12W Putih",          7, 38000*7,  "keluar", date('Y-m-d H:i:s',strtotime('-15 days 11:00:00')), "-", 0),
        array("LMP-003","Lampu Philips LED 12W Putih",          6, 38000*6,  "keluar", date('Y-m-d H:i:s',strtotime('-10 days 09:30:00')), "-", 0),
        array("LMP-003","Lampu Philips LED 12W Putih",          6, 38000*6,  "keluar", date('Y-m-d H:i:s',strtotime('-5 days 15:00:00')),  "-", 0),

        array("LMP-009","Lampu Hannochs LED 7W Putih",         10, 15000*10, "keluar", date('Y-m-d H:i:s',strtotime('-27 days 10:00:00')), "-", 0),
        array("LMP-009","Lampu Hannochs LED 7W Putih",         12, 15000*12, "keluar", date('Y-m-d H:i:s',strtotime('-21 days 13:00:00')), "-", 0),
        array("LMP-009","Lampu Hannochs LED 7W Putih",          8, 15000*8,  "keluar", date('Y-m-d H:i:s',strtotime('-14 days 11:30:00')), "-", 0),
        array("LMP-009","Lampu Hannochs LED 7W Putih",         12, 15000*12, "keluar", date('Y-m-d H:i:s',strtotime('-7 days 09:00:00')),  "-", 0),

        array("KBL-012","Isolasi PVC Hitam 10M",               12, 5000*12,  "keluar", date('Y-m-d H:i:s',strtotime('-29 days 08:30:00')), "-", 0),
        array("KBL-012","Isolasi PVC Hitam 10M",               15, 5000*15,  "keluar", date('Y-m-d H:i:s',strtotime('-22 days 10:00:00')), "-", 0),
        array("KBL-012","Isolasi PVC Hitam 10M",               14, 5000*14,  "keluar", date('Y-m-d H:i:s',strtotime('-16 days 14:30:00')), "-", 0),
        array("KBL-012","Isolasi PVC Hitam 10M",                7, 5000*7,   "keluar", date('Y-m-d H:i:s',strtotime('-9 days 11:00:00')),  "-", 0),
        array("KBL-012","Isolasi PVC Hitam 10M",                7, 5000*7,   "keluar", date('Y-m-d H:i:s',strtotime('-3 days 09:30:00')),  "-", 0),

        array("SKT-007","Saklar Tunggal Panasonic Wide",        6, 22500*6,  "keluar", date('Y-m-d H:i:s',strtotime('-26 days 11:00:00')), "-", 0),
        array("SKT-007","Saklar Tunggal Panasonic Wide",        8, 22500*8,  "keluar", date('Y-m-d H:i:s',strtotime('-18 days 14:00:00')), "-", 0),
        array("SKT-007","Saklar Tunggal Panasonic Wide",        6, 22500*6,  "keluar", date('Y-m-d H:i:s',strtotime('-11 days 10:30:00')), "-", 0),
        array("SKT-007","Saklar Tunggal Panasonic Wide",        5, 22500*5,  "keluar", date('Y-m-d H:i:s',strtotime('-4 days 09:00:00')),  "-", 0),

        array("LMP-011","Lampu Kedaton LED 5W Putih",          15, 10000*15, "keluar", date('Y-m-d H:i:s',strtotime('-25 days 08:30:00')), "-", 0),
        array("LMP-011","Lampu Kedaton LED 5W Putih",          18, 10000*18, "keluar", date('Y-m-d H:i:s',strtotime('-18 days 10:00:00')), "-", 0),
        array("LMP-011","Lampu Kedaton LED 5W Putih",          15, 10000*15, "keluar", date('Y-m-d H:i:s',strtotime('-10 days 14:00:00')), "-", 0),

        // === HAMPIR TIDAK LAKU — masuk panel KURANGI STOK ===
        // LMP-013, LMP-018, FIT-004 — masing-masing hanya 1 transaksi kecil
        array("FIT-004","Armatur TL 2x36W Rangka Lampu",        1, 120000*1, "keluar", date('Y-m-d H:i:s',strtotime('-20 days 15:00:00')), "-", 0),
        array("LMP-013","Lampu Downlight Osram 9W Bulat",        1, 95000*1,  "keluar", date('Y-m-d H:i:s',strtotime('-25 days 11:00:00')), "-", 0),
        // LMP-018, PNL-004, KBL-017, FIT-014 → sengaja 0 transaksi (tidak laku sama sekali)

        // === POTENSI — masuk panel PUSH PENJUALAN ===
        array("LMP-012","Lampu Downlight Philips 7W Kotak",      2, 85000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-22 days 10:00:00')), "-", 0),
        array("LMP-012","Lampu Downlight Philips 7W Kotak",      2, 85000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-12 days 14:30:00')), "-", 0),

        array("PRK-003","Tang Kombinasi 7 Inch Tekiro",           1, 58000*1,  "keluar", date('Y-m-d H:i:s',strtotime('-19 days 11:00:00')), "-", 0),
        array("PRK-003","Tang Kombinasi 7 Inch Tekiro",           1, 58000*1,  "keluar", date('Y-m-d H:i:s',strtotime('-8 days 15:30:00')),  "-", 0),

        array("KBL-002","Kabel Eterna NYM 3x2.5 (50M)",          1, 650000*1, "keluar", date('Y-m-d H:i:s',strtotime('-15 days 13:00:00')), "-", 0),

        array("LMP-021","Lampu Sensor Cahaya (Photo Sensor) 9W Philips", 1, 48000, "keluar", date('Y-m-d H:i:s',strtotime('-17 days 10:00:00')), "-", 0),
        array("LMP-021","Lampu Sensor Cahaya (Photo Sensor) 9W Philips", 1, 48000, "keluar", date('Y-m-d H:i:s',strtotime('-6 days 14:00:00')),  "-", 0),

        array("PRK-002","Tespen Non-Kontak (Voltage Detector LED)", 1, 35000, "keluar", date('Y-m-d H:i:s',strtotime('-11 days 10:30:00')), "-", 0),

        array("SKT-013","Stop Kontak AC Set (Kaki 3 + Steker) Broco", 1, 58000, "keluar", date('Y-m-d H:i:s',strtotime('-20 days 09:00:00')), "-", 0),
        array("SKT-013","Stop Kontak AC Set (Kaki 3 + Steker) Broco", 1, 58000, "keluar", date('Y-m-d H:i:s',strtotime('-9 days 11:00:00')),  "-", 0),

        // === TRANSAKSI HARIAN BIASA ===
        array("LMP-001","Lampu Philips LED 5W Putih",            4, 18000*4,  "keluar", date('Y-m-d H:i:s',strtotime('-29 days 09:00:00')), "-", 0),
        array("KBL-011","Isolasi Bakar Nitto 3M (Hitam)",        5, 8500*5,   "keluar", date('Y-m-d H:i:s',strtotime('-28 days 10:30:00')), "-", 0),
        array("SKT-005","Steker T (Tancap) Broco 3 Lubang",      8, 18000*8,  "keluar", date('Y-m-d H:i:s',strtotime('-27 days 11:00:00')), "-", 0),
        array("FIT-008","Kotak Sambung (T-Dos) Broco",          12, 5500*12,  "keluar", date('Y-m-d H:i:s',strtotime('-26 days 14:00:00')), "-", 0),
        array("LMP-001","Lampu Philips LED 5W Putih",            6, 18000*6,  "keluar", date('Y-m-d H:i:s',strtotime('-25 days 10:00:00')), "-", 0),
        array("SKT-002","Stop Kontak Broco Arde 4 Lubang",       3, 65000*3,  "keluar", date('Y-m-d H:i:s',strtotime('-24 days 09:30:00')), "-", 0),
        array("KBL-006","Kabel Roll Uticon 5 Meter 3 Lubang",    2, 78000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-23 days 11:00:00')), "-", 0),
        array("FIT-005","Pipa PVC Conduit 5/8 (3M)",             6, 18000*6,  "keluar", date('Y-m-d H:i:s',strtotime('-22 days 14:30:00')), "-", 0),
        array("LMP-002","Lampu Philips LED 5W Kuning",           5, 18000*5,  "keluar", date('Y-m-d H:i:s',strtotime('-21 days 09:00:00')), "-", 0),
        array("SKT-001","Stop Kontak Broco Arde 2 Lubang",       4, 25000*4,  "keluar", date('Y-m-d H:i:s',strtotime('-20 days 10:30:00')), "-", 0),
        array("KBL-009","Kabel HDMI 1.5M Gold v2.0",             3, 35000*3,  "keluar", date('Y-m-d H:i:s',strtotime('-19 days 13:00:00')), "-", 0),
        array("FIT-001","Fitting Gantung E27 Broco",             6, 12500*6,  "keluar", date('Y-m-d H:i:s',strtotime('-18 days 14:00:00')), "-", 0),
        array("LMP-004","Lampu Philips LED 12W Kuning",          4, 38000*4,  "keluar", date('Y-m-d H:i:s',strtotime('-17 days 10:00:00')), "-", 0),
        array("SKT-003","Stop Kontak Panasonic Wide 2 Lubang",   3, 32000*3,  "keluar", date('Y-m-d H:i:s',strtotime('-16 days 09:30:00')), "-", 0),
        array("KBL-001","Kabel Eterna NYM 2x1.5 (50M)",          1, 295000,   "keluar", date('Y-m-d H:i:s',strtotime('-15 days 11:00:00')), "-", 0),
        array("FIT-002","Fitting Tanam E27 Broco",               4, 15000*4,  "keluar", date('Y-m-d H:i:s',strtotime('-14 days 14:00:00')), "-", 0),
        array("LMP-005","Lampu Osram LED 9W Putih",              3, 32000*3,  "keluar", date('Y-m-d H:i:s',strtotime('-13 days 10:30:00')), "-", 0),
        array("SKT-008","Saklar Seri (2 Tombol) Panasonic",      2, 35000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-12 days 09:00:00')), "-", 0),
        array("KBL-013","Isolasi PVC Warna-warni 10M",           6, 6000*6,   "keluar", date('Y-m-d H:i:s',strtotime('-11 days 11:30:00')), "-", 0),
        array("FIT-007","Klem Pipa 5/8 (isi 100 pcs)",           3, 12000*3,  "keluar", date('Y-m-d H:i:s',strtotime('-10 days 14:00:00')), "-", 0),
        array("LMP-007","Lampu Panasonic LED 8W Daylight",       4, 29000*4,  "keluar", date('Y-m-d H:i:s',strtotime('-9 days 10:00:00')),  "-", 0),
        array("SKT-010","Steker Bulat 2 Pin Panasonic",          8, 8500*8,   "keluar", date('Y-m-d H:i:s',strtotime('-8 days 09:30:00')),  "-", 0),
        array("KBL-010","Kabel HDMI 3M Gold v2.0",               2, 55000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-7 days 11:00:00')),  "-", 0),
        array("FIT-009","Terminal Box 5 Strip Broco",            2, 35000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-6 days 13:00:00')),  "-", 0),
        array("LMP-010","Lampu Hannochs LED 7W Kuning",          5, 15000*5,  "keluar", date('Y-m-d H:i:s',strtotime('-5 days 10:00:00')),  "-", 0),
        array("SKT-004","Stop Kontak Panasonic Wide 3 Lubang",   2, 55000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-4 days 09:00:00')),  "-", 0),
        array("KBL-003","Kabel Supreme NYA 1.5 (100M) Merah",   1, 180000,   "keluar", date('Y-m-d H:i:s',strtotime('-3 days 11:00:00')),  "-", 0),
        array("FIT-022","Cable Ties Hitam 20cm (Isi 100 pcs)",   3, 14000*3,  "keluar", date('Y-m-d H:i:s',strtotime('-2 days 14:00:00')),  "-", 0),
        array("LMP-022","Lampu TL LED Tube 18W 120cm Philips",   2, 42000*2,  "keluar", date('Y-m-d H:i:s',strtotime('-1 days 10:00:00')),  "-", 0),
        array("PRK-001","Tespen Listrik Obeng Tekiro",            3, 15000*3,  "keluar", date('Y-m-d H:i:s',strtotime('today 09:30:00')),    "-", 0),
        array("FIT-016","Inbow Dus (Mangkok Tanam) Hitam Tebal", 20, 2500*20, "keluar", date('Y-m-d H:i:s',strtotime('today 10:00:00')),    "-", 0),
        array("LMP-003","Lampu Philips LED 12W Putih",            4, 38000*4,  "keluar", date('Y-m-d H:i:s',strtotime('today 11:00:00')),   "-", 0),
        array("KBL-012","Isolasi PVC Hitam 10M",                  5, 5000*5,   "keluar", date('Y-m-d H:i:s',strtotime('today 13:30:00')),   "-", 0),

        // Barang masuk dari supplier
        array("LMP-003","Lampu Philips LED 12W Putih",           30, 30000*30, "masuk", date('Y-m-d H:i:s',strtotime('-28 days')), "PT. Philips Jaya Abadi",          30000),
        array("LMP-009","Lampu Hannochs LED 7W Putih",           40, 12000*40, "masuk", date('Y-m-d H:i:s',strtotime('-26 days')), "CV. Hannochs Distributor",        12000),
        array("KBL-012","Isolasi PVC Hitam 10M",                 60,  3500*60, "masuk", date('Y-m-d H:i:s',strtotime('-24 days')), "Toko Grosir Bintang Jaya",         3500),
        array("SKT-007","Saklar Tunggal Panasonic Wide",         30, 18000*30, "masuk", date('Y-m-d H:i:s',strtotime('-20 days')), "PT. Panasonic Gobel Indonesia",   18000),
        array("LMP-011","Lampu Kedaton LED 5W Putih",            50,  7500*50, "masuk", date('Y-m-d H:i:s',strtotime('-18 days')), "CV. Kedaton Distributor",          7500),
        array("FIT-016","Inbow Dus (Mangkok Tanam) Hitam Tebal",100,  1500*100,"masuk", date('Y-m-d H:i:s',strtotime('-15 days')), "Toko Grosir Bintang Jaya",         1500),
        array("FIT-008","Kotak Sambung (T-Dos) Broco",           80,  3500*80, "masuk", date('Y-m-d H:i:s',strtotime('-12 days')), "PT. Broco Components Indonesia",   3500),
    );

    // Ambil nomor nota terakhir supaya tidak bentrok
    $q_lp = $koneksi->query("SELECT no_nota FROM penjualan WHERE no_nota LIKE 'POS-%' ORDER BY id DESC LIMIT 1");
    $last_pos = $q_lp->num_rows > 0 ? (int) substr($q_lp->fetch_assoc()['no_nota'], 4) : 0;
    $q_ls = $koneksi->query("SELECT no_nota FROM penjualan WHERE no_nota LIKE 'STK-%' ORDER BY id DESC LIMIT 1");
    $last_stk = $q_ls->num_rows > 0 ? (int) substr($q_ls->fetch_assoc()['no_nota'], 4) : 0;

    $stmt2 = $koneksi->prepare("INSERT INTO penjualan (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal, vendor, harga_beli) VALUES (?,?,?,?,?,?,?,?,?)");
    foreach ($trx_ai as $d) {
        $no_nota = $d[4] == 'keluar'
            ? 'POS-' . str_pad(++$last_pos, 5, '0', STR_PAD_LEFT)
            : 'STK-' . str_pad(++$last_stk, 5, '0', STR_PAD_LEFT);
        $stmt2->bind_param("sssiisssi", $no_nota,$d[0],$d[1],$d[2],$d[3],$d[4],$d[5],$d[6],$d[7]);
        $stmt2->execute();
    }
    $stmt2->close();
}
