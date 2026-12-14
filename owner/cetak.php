<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php

    // Ambil semua data yang dibutuhkan untuk cetak
    $bln_cetak = queryText('bln', date('Y-m'));
    if (!preg_match('/^[0-9]{4}-(?:0[1-9]|1[0-2])$/D', $bln_cetak)) {
        $bln_cetak = date('Y-m');
    }
    $bln_label  = date('F Y', strtotime($bln_cetak . '-01'));

    // Rekap penjualan bulanan per barang
    $q_rekap = $koneksi->query("
        SELECT nama_barang, kode_barang, satuan,
               SUM(CASE WHEN tipe_transaksi='keluar' THEN qty  ELSE 0 END) as qty_keluar,
               SUM(CASE WHEN tipe_transaksi='keluar' THEN total ELSE 0 END) as nilai_keluar,
               SUM(CASE WHEN tipe_transaksi='masuk'  THEN qty  ELSE 0 END) as qty_masuk,
               SUM(CASE WHEN tipe_transaksi='masuk'  THEN total ELSE 0 END) as nilai_masuk
        FROM penjualan
        WHERE DATE_FORMAT(tanggal,'%Y-%m') = '" . $koneksi->real_escape_string($bln_cetak) . "'
        GROUP BY kode_barang, nama_barang, satuan
        ORDER BY nama_barang
    ");

    // Transaksi harian bulan ini
    $q_harian = $koneksi->query("
        SELECT DATE(tanggal) as tgl,
               SUM(CASE WHEN tipe_transaksi='keluar' THEN total ELSE 0 END) as omset,
               SUM(CASE WHEN tipe_transaksi='masuk'  THEN total ELSE 0 END) as pembelian,
               COUNT(DISTINCT CASE WHEN tipe_transaksi='keluar' THEN no_nota END) as nota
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
    $daftar_kulakan = restockList(inventoryDemand($koneksi));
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
        (3) Kebutuhan Kulakan &nbsp;|&nbsp;
        (4) Rekap Pemasukan &amp; Pengeluaran Bulanan &nbsp;|&nbsp;
        (5) Transaksi Harian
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
                <th class="r">Harga Beli per Satuan</th>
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
                    <td class="c mono-print"><?= e(displayReceiptQuantity($row)) ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['harga_beli'],0,',','.') ?> / <?= e($row['satuan_nota'] ?? $row['satuan']) ?></td>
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
                    <td class="c mono-print" style="<?= $kritis ? 'color:red;font-weight:700' : '' ?>"><?= e(displayStock($row['stok'], $row['satuan'])) ?></td>
                    <td class="c mono-print"><?= e(displayStock($row['min_stok'], $row['satuan'])) ?></td>
                    <td class="c"><?= $row['aktif'] ? ($kritis ? '⚠ KRITIS' : '✔ AMAN') : 'Nonaktif' ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['harga'],0,',','.') ?> / <?= e(sellingUnit($row['satuan'])) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="print-section">
        <div class="print-header">
            <h1>DAFTAR KEBUTUHAN KULAKAN</h1>
            <p>Per <?= date('d/m/Y') ?> &nbsp;|&nbsp; <?= e($nama_toko) ?></p>
        </div>
        <?php require __DIR__ . '/tabel-kulakan.php'; ?>
    </div>

    <!-- Rekap pemasukan & pengeluaran bulanan per barang -->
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
                    <td class="mono-print" style="font-size:10px"><?= e($row['kode_barang']) ?></td>
                    <td><?= htmlspecialchars($row['nama_barang']?:$row['kode_barang']) ?></td>
                    <td class="c mono-print"><?= e(displayStock($row['qty_masuk'], $row['satuan'])) ?></td>
                    <td class="r mono-print">Rp <?= number_format($row['nilai_masuk'],0,',','.') ?></td>
                    <td class="c mono-print"><?= e(displayStock($row['qty_keluar'], $row['satuan'])) ?></td>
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
