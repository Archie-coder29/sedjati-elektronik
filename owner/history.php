<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php
function historyDate(string $value): string
{
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return '';
    }
    [$year, $month, $day] = array_map('intval', explode('-', $value));
    return checkdate($month, $day, $year) ? $value : '';
}

$f_tipe = queryText('tipe', 'semua');
if (!in_array($f_tipe, ['semua', 'masuk', 'keluar'], true)) {
    $f_tipe = 'semua';
}
$f_dari = historyDate(queryText('dari'));
$f_sampai = historyDate(queryText('sampai'));
$f_cepat = queryText('cepat');
$expand = queryText('expand');

$quickDates = ['hari' => date('Y-m-d'), '7hari' => date('Y-m-d', strtotime('-6 days')), 'bulan' => date('Y-m-01')];
if (isset($quickDates[$f_cepat])) {
    $f_dari = $quickDates[$f_cepat];
    $f_sampai = date('Y-m-d');
}
$whereDate = '';
if ($f_dari !== '') {
    $whereDate .= " AND tanggal >= '$f_dari'";
}
if ($f_sampai !== '') {
    $whereDate .= " AND DATE(tanggal) <= '$f_sampai'";
}

$riwayat = $q_nota = null;
$total_filter = ['t' => 0, 'c' => 0];
if ($f_tipe !== 'keluar') {
    $riwayat = $koneksi->query("SELECT p.*, s.no_fisik, s.catatan FROM penjualan p LEFT JOIN nota_scan s ON s.no_nota = p.no_nota
        WHERE tipe_transaksi = 'masuk' $whereDate ORDER BY tanggal DESC, id DESC LIMIT 100");
    $incoming = $koneksi->query("SELECT SUM(total) AS t, COUNT(DISTINCT no_nota) AS c FROM penjualan WHERE tipe_transaksi = 'masuk' $whereDate")->fetch_assoc();
    $total_filter['t'] += $incoming['t'] ?? 0;
    $total_filter['c'] += $incoming['c'];
}
if ($f_tipe !== 'masuk') {
    $q_nota = $koneksi->query("SELECT n.*, s.no_fisik FROM nota n LEFT JOIN nota_scan s ON s.no_nota = n.no_nota
        WHERE 1=1 $whereDate ORDER BY tanggal DESC, id DESC LIMIT 100");
    $outgoing = $koneksi->query("SELECT SUM(total_nota) AS t, COUNT(*) AS c FROM nota WHERE 1=1 $whereDate")->fetch_assoc();
    $total_filter['t'] += $outgoing['t'] ?? 0;
    $total_filter['c'] += $outgoing['c'];
}
?>

<div class="card no-print">
    <div class="date-filter-bar">
        <label>Filter Cepat:</label>
        <a href="?view=history&amp;tipe=<?= e($f_tipe) ?>&amp;cepat=hari"  class="date-btn <?= $f_cepat=='hari'  ?'on':'' ?>">Hari Ini</a>
        <a href="?view=history&amp;tipe=<?= e($f_tipe) ?>&amp;cepat=7hari" class="date-btn <?= $f_cepat=='7hari' ?'on':'' ?>">7 Hari</a>
        <a href="?view=history&amp;tipe=<?= e($f_tipe) ?>&amp;cepat=bulan" class="date-btn <?= $f_cepat=='bulan' ?'on':'' ?>">Bulan Ini</a>
        <span style="margin:0 6px; color:var(--slate-300)">|</span>
        <form method="GET" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="hidden" name="view" value="history">
            <select name="tipe" class="form-select" style="width:160px; height:34px; font-size:12px;">
                <option value="semua"  <?= $f_tipe=='semua'  ?'selected':'' ?>>Semua Tipe</option>
                <option value="keluar" <?= $f_tipe=='keluar' ?'selected':'' ?>>Penjualan (per Nota)</option>
                <option value="masuk"  <?= $f_tipe=='masuk'  ?'selected':'' ?>>Restok Masuk</option>
            </select>
            <input type="date" name="dari"   value="<?= e($f_dari) ?>"   class="form-input" style="width:150px; height:34px; font-size:12px;">
            <span style="font-size:12px; color:var(--slate-400)">s/d</span>
            <input type="date" name="sampai" value="<?= e($f_sampai) ?>" class="form-input" style="width:150px; height:34px; font-size:12px;">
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

    <?php if ($riwayat): ?>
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
                    <td><span class="mono" style="color:var(--emerald-700); font-size:12px"><?= e($row['no_nota']) ?></span>
                        <?php if ($row['no_fisik']): ?><div class="card-sub">Fisik <?= e($row['no_fisik']) ?></div><?php endif; ?>
                    </td>
                    <td style="font-size:12px; white-space:nowrap">
                        <?= date('d M Y', strtotime($row['tanggal'])) ?><br>
                        <span style="color:var(--slate-400)"><?= date('H:i', strtotime($row['tanggal'])) ?></span>
                    </td>
                    <td>
                        <div class="fw-bold"><?= e($row['nama_barang']?:$row['kode_barang']) ?></div>
                        <div style="font-size:11px; color:var(--slate-400)"><?= e($row['kode_barang']) ?></div>
                    </td>
                    <td class="col-c"><span class="bdg bdg-green mono">+<?= e(displayReceiptQuantity($row)) ?></span></td>
                    <td style="font-size:12px; color:var(--slate-500)"><?= e($row['vendor']) ?>
                        <?php if ($row['catatan']): ?><div class="card-sub"><?= e($row['catatan']) ?></div><?php endif; ?>
                    </td>
                    <td class="col-r mono fw-bold text-green">Rp <?= number_format($row['total'],0,',','.') ?></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--slate-400)">Tidak ada data restok.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php endif; ?>

    <?php if ($q_nota): ?>
    <!-- Penjualan per nota -->
    <div class="tbl-wrap">
        <table class="tbl">
            <thead><tr>
                <th>No. Nota</th>
                <th>Tanggal &amp; Waktu</th>
                <th>Pembeli / Catatan</th>
                <th class="col-c">Jml Item</th>
                <th class="col-r">Total Nota</th>
                <th class="col-c">Detail</th>
            </tr></thead>
            <tbody>
                <?php
                if ($q_nota && $q_nota->num_rows > 0):
                    while ($row = $q_nota->fetch_assoc()):
                        $is_expand = ($expand == $row['no_nota']);
                ?>
                <tr style="<?= $is_expand ? 'background:var(--amber-50)' : '' ?>">
                    <td><span class="mono" style="color:var(--amber-600); font-size:12px; font-weight:700"><?= e($row['no_nota']) ?></span>
                        <?php if ($row['no_fisik']): ?><div class="card-sub">Fisik <?= e($row['no_fisik']) ?></div><?php endif; ?>
                    </td>
                    <td style="font-size:12px; white-space:nowrap">
                        <?= date('d M Y', strtotime($row['tanggal'])) ?><br>
                        <span style="color:var(--slate-400)"><?= date('H:i', strtotime($row['tanggal'])) ?></span>
                    </td>
                    <td style="font-size:13px; color:var(--slate-600)">
                        <?php if ($row['nama_pembeli'] !== null || $row['metode_pembayaran'] !== null): ?>
                            <div class="fw-bold"><?= e(implode(' · ', array_filter([$row['nama_pembeli'], receiptPayments()[$row['metode_pembayaran']] ?? null]))) ?></div>
                        <?php endif; ?>
                        <?php if ($row['deskripsi'] || ($row['nama_pembeli'] === null && $row['metode_pembayaran'] === null)): ?>
                            <?= e($row['deskripsi'] ?: '—') ?>
                        <?php endif; ?>
                    </td>
                    <td class="col-c">
                        <span class="bdg bdg-amber"><?= $row['jml_item'] ?> item</span>
                    </td>
                    <td class="col-r mono fw-bold text-red">Rp <?= number_format($row['total_nota'],0,',','.') ?></td>
                    <td class="col-c">
                        <?php
                        $link_param = http_build_query(['view'=>'history','tipe'=>$f_tipe,'cepat'=>$f_cepat,'dari'=>$f_dari,'sampai'=>$f_sampai,'expand'=> $is_expand ? '' : $row['no_nota']]);
                        ?>
                        <a href="?<?= e($link_param) ?>" class="btn btn-ghost btn-sm">
                            <span class="material-symbols-outlined" style="font-size:16px"><?= $is_expand ? 'expand_less' : 'expand_more' ?></span>
                        </a>
                    </td>
                </tr>
                <?php if ($is_expand):
                    $q_detail = $koneksi->query("SELECT * FROM penjualan WHERE no_nota='" . $koneksi->real_escape_string($row['no_nota']) . "' AND tipe_transaksi='keluar'");
                ?>
                <tr>
                    <td colspan="6" style="padding:0; background:var(--amber-50);">
                        <div style="padding:12px 20px; border-top:1px solid var(--amber-200);">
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
                                        $harga_sat = $d['harga_jual'] ?? ($d['qty'] > 0 ? $d['total'] / $d['qty'] : 0);
                                    ?>
                                    <tr style="border-top:1px solid #e2e8f020;">
                                        <td style="padding:5px 8px; font-weight:600"><?= e($d['nama_barang']) ?></td>
                                        <td style="padding:5px 8px; text-align:center; font-family:var(--font-mono)"><?= e(displayReceiptQuantity($d)) ?></td>
                                        <td style="padding:5px 8px; text-align:right; font-family:var(--font-mono)">Rp <?= number_format($harga_sat,0,',','.') ?> / <?= e($d['satuan_nota'] ?? sellingUnit($d['satuan'])) ?></td>
                                        <td style="padding:5px 8px; text-align:right; font-family:var(--font-mono); font-weight:700">Rp <?= number_format($d['total'],0,',','.') ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                                <tfoot>
                                    <tr style="border-top:2px solid var(--amber-200);">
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
