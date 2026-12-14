<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php
    $q_lap  = $koneksi->query("SELECT SUM(total) as omset FROM penjualan WHERE tipe_transaksi='keluar'");
    $omset  = $q_lap->fetch_assoc()['omset'] ?: 0;
    $laba   = $omset * 0.275;

    $q_bln = $koneksi->query("SELECT DATE_FORMAT(tanggal,'%Y-%m') as bln, DATE_FORMAT(tanggal,'%b %Y') as label, SUM(total) as omset FROM penjualan WHERE tipe_transaksi='keluar' GROUP BY bln, label ORDER BY bln");
    $bln_labels = []; $bln_data = [];
    while ($rb = $q_bln->fetch_assoc()) { $bln_labels[] = $rb['label']; $bln_data[] = (int)$rb['omset']; }

    $q_grp = $koneksi->query("SELECT nama_barang, kode_barang, satuan, SUM(qty) as jml, SUM(total) as duit FROM penjualan WHERE tipe_transaksi='keluar' GROUP BY kode_barang, nama_barang, satuan ORDER BY duit DESC");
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
        <div class="kpi-label">Estimasi Laba Kotor (27,5%)</div>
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
    <div class="chart-wrap"><canvas id="barChart" data-chart="bar" data-labels="<?= e(json_encode($bln_labels)) ?>" data-values="<?= e(json_encode($bln_data)) ?>"></canvas></div>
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
                    <td><span class="mono" style="font-size:12px; color:var(--amber-600)"><?= e($row['kode_barang']) ?></span></td>
                    <td class="col-c"><span class="bdg bdg-amber"><?= e(displayStock($row['jml'], $row['satuan'])) ?></span></td>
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

<script defer src="assets/js/grafik.js"></script>
