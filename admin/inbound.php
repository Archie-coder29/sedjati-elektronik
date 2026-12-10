<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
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
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="simpan_masuk">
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
                        echo "<option value='" . e($b['kode']) . "'>" . e($b['nama']) . " — Stok: " . (int) $b['stok'] . "</option>";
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
            <button type="submit" class="btn btn-green btn-block btn-lg" style="margin-top:4px;">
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
                            <div style="font-size:11px; color:var(--slate-400)"><?= e($row['kode_barang']) ?></div>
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
