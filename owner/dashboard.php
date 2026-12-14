<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php
    $q_stat = $koneksi->query("SELECT SUM(total) as omset, COUNT(DISTINCT no_nota) as trx FROM penjualan WHERE DATE(tanggal)=CURDATE() AND tipe_transaksi='keluar'");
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

    $semua_brg = inventoryDemand($koneksi);
    $daftar_kulakan = restockList($semua_brg);
    $kulakan_sku = array_column($daftar_kulakan, null, 'kode');
    $rekomendasi_restok = array_slice($daftar_kulakan, 0, 5);
    $rekomendasi_kurangi  = [];   // tidak laku + stok masih banyak
    $rekomendasi_push     = [];   // penjualan rendah tapi margin bagus / belum pernah dipromosikan

    $salesByUnit = [];
    foreach ($semua_brg as $rb) {
        $unit = $rb['satuan'];
        $salesByUnit[$unit] ??= ['total' => 0, 'count' => 0];
        $salesByUnit[$unit]['total'] += $rb['total_terjual'];
        $salesByUnit[$unit]['count']++;
    }

    foreach ($semua_brg as $b) {
        $unitSales = $salesByUnit[$b['satuan']];
        $avg_terjual = $unitSales['total'] / $unitSales['count'];
        $b['avg_terjual'] = $avg_terjual;
        $kritis        = $b['stok'] <= $b['min_stok'];
        $stok_banyak   = $b['stok'] >= $b['min_stok'] * 3;
        $tidak_laku    = $b['total_terjual'] <= $avg_terjual * 0.2;   // di bawah 20% rata-rata
        $margin_bagus  = $b['harga'] >= 25000;                          // harga jual ≥ 25rb = margin layak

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

    // Kurangi → yang paling tidak laku duluan
    usort($rekomendasi_kurangi, function ($a, $b) {
        return ($a['total_terjual'] / max(1, $a['avg_terjual'])) <=> ($b['total_terjual'] / max(1, $b['avg_terjual']));
    });
    // Push → yang margin paling tinggi duluan
    usort($rekomendasi_push,    function($a,$b){ return $b['harga'] - $a['harga']; });

    // Batasi masing-masing 5 item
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
    <div class="chart-wrap"><canvas id="omsetChart" data-chart="line" data-labels="<?= e(json_encode($chart_labels)) ?>" data-values="<?= e(json_encode($chart_data)) ?>"></canvas></div>
</div>

<!-- ============================================================ -->
<!-- REKOMENDASI STOK                                             -->
<!-- ============================================================ -->
<div class="ai-panel">
    <div class="ai-panel-header">
        <div style="display:flex; align-items:center; gap:12px;">
            <div class="ai-badge-icon">✦</div>
            <div>
                <div class="ai-panel-title">Rekomendasi Stok</div>
                <div class="ai-panel-sub">Analisis otomatis berdasarkan data transaksi 30 hari terakhir · Diperbarui: <?= $insight_time ?></div>
            </div>
        </div>
        <a class="btn btn-slate btn-sm" href="?view=kulakan">Lihat Daftar Kulakan</a>
    </div>

    <div class="ai-grid">

        <!-- KARTU 1: Prioritas Restok -->
        <div class="ai-card ai-card-red">
            <div class="ai-card-label">
                <span class="ai-label-dot ai-dot-red"></span>
                PRIORITAS RESTOK SEGERA
            </div>
            <div class="ai-card-desc">
                Saran menggunakan stok minimum, penjualan 30 hari terakhir, dan waktu tunggu vendor. Jumlah dibulatkan ke kemasan beli jika tersedia.
            </div>
            <?php if (count($rekomendasi_restok) > 0): ?>
            <div class="ai-item-list">
                <?php foreach ($rekomendasi_restok as $item): ?>
                <div class="ai-item">
                    <div class="ai-item-left">
                        <div class="ai-item-nama"><?= htmlspecialchars($item['nama']) ?></div>
                        <div class="ai-item-meta">
                            <span class="ai-meta-tag"><?= htmlspecialchars($item['kategori']) ?></span>
                            <span class="ai-meta-tag ai-tag-red">Terjual <?= e(displayStock($item['total_terjual'], $item['satuan'])) ?> / 30 hari</span>
                            <?php if ($item['hari_tunggu'] !== null): ?>
                            <span class="ai-meta-tag"><?= (int) $item['hari_tunggu'] ?> hari tunggu</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="ai-item-right">
                        <div class="ai-stok-now">Sisa: <strong><?= e(displayStock($item['stok'], $item['satuan'])) ?></strong></div>
                        <div class="ai-stok-saran">Saran kulak <strong><?= e($item['suggestion']) ?></strong></div>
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
                                <?= $item['total_terjual'] == 0 ? 'Belum terjual 30 hari' : 'Terjual hanya ' . e(displayStock($item['total_terjual'], $item['satuan'])) ?>
                            </span>
                        </div>
                    </div>
                    <div class="ai-item-right">
                        <div class="ai-stok-now">Stok: <strong><?= e(displayStock($item['stok'], $item['satuan'])) ?></strong></div>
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
                    $persen = $item['avg_terjual'] > 0 ? round(($item['total_terjual'] / $item['avg_terjual']) * 100) : 0;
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
                        <span class="ai-push-bar-label"><?= e(displayStock($item['total_terjual'], $item['satuan'])) ?> terjual (<?= $persen ?>% dari rata-rata)</span>
                    </div>
                    <div class="ai-push-stok">Stok tersedia: <strong><?= e(displayStock($item['stok'], $item['satuan'])) ?></strong></div>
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
                    <td><span class="mono" style="font-size:12px; color:var(--amber-600)"><?= e($row['kode']) ?></span></td>
                    <td class="col-c"><span class="bdg bdg-red mono"><?= e(displayStock($row['stok'], $row['satuan'])) ?></span></td>
                    <td class="col-c" style="color:var(--slate-400)"><?= e(displayStock($row['min_stok'], $row['satuan'])) ?></td>
                    <td class="col-c"><span class="bdg bdg-amber"><?= e($kulakan_sku[$row['kode']]['suggestion']) ?></span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script defer src="assets/js/grafik.js"></script>
