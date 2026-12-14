<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<div class="col-2">

    <!-- Form Barang Masuk -->
    <div class="card mb-0">
        <div class="card-header" style="margin-bottom:16px">
            <div>
                <div class="card-title">Nota Barang Masuk</div>
                <div class="card-sub">Catat berdasarkan nota fisik dari supplier</div>
            </div>
            <a class="btn btn-ghost btn-sm" href="?view=scan_masuk">Unggah atau Scan Nota</a>
        </div>
        <form method="POST" id="form-barang-masuk">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="simpan_masuk">
            <input type="hidden" name="simpan_token" value="<?= e(bin2hex(random_bytes(16))) ?>">
            <div class="form-group">
                <label class="form-label" for="vendor-masuk">Nama Vendor / PT Supplier</label>
                <input type="text" id="vendor-masuk" name="vendor" class="form-input" maxlength="150" required>
            </div>
            <div id="barang-masuk-items">
                <fieldset class="inbound-item">
                    <legend>Barang yang Datang</legend>
                    <label class="form-group">
                        <span class="form-label">Barang</span>
                        <select name="barang_masuk[0][kode]" data-field="kode" class="form-select" required>
                            <option value="">— Pilih Barang —</option>
                            <?php
                            $brg_masuk = $koneksi->query("SELECT kode, nama, satuan, satuan_kemasan, isi_kemasan FROM barang
                                WHERE aktif = 1 ORDER BY kategori, nama");
                            while ($b = $brg_masuk->fetch_assoc()):
                            ?>
                            <option value="<?= e($b['kode']) ?>" data-unit="<?= e($b['satuan']) ?>"
                                    data-package="<?= e($b['satuan_kemasan']) ?>" data-package-size="<?= (int) $b['isi_kemasan'] ?>">
                                <?= e($b['nama'] . ' · ' . $b['kode']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </label>
                    <div class="form-grid-2">
                        <label class="form-group">
                            <span class="form-label">Jumlah</span>
                            <input type="number" name="barang_masuk[0][qty]" data-field="qty" value="1" min="1" class="form-input" required>
                        </label>
                        <label class="form-group">
                            <span class="form-label">Satuan</span>
                            <select name="barang_masuk[0][satuan]" data-field="satuan" class="form-select">
                                <option value="">Satuan stok</option>
                            </select>
                        </label>
                    </div>
                    <label class="form-group">
                        <span class="form-label" data-price-label>Harga Beli per Satuan (Rp)</span>
                        <input type="number" name="barang_masuk[0][harga]" data-field="harga" placeholder="0" min="0" max="2147483647" class="form-input" required>
                    </label>
                    <button type="button" data-remove class="btn btn-ghost btn-sm" hidden>Hapus barang</button>
                </fieldset>
            </div>
            <button type="button" id="tambah-baris-masuk" class="btn btn-slate btn-sm">
                <span class="material-symbols-outlined">add</span> Tambah Barang
            </button>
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
                <div class="card-sub">15 baris barang terakhir</div>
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
                        <th class="col-r">Harga Beli per Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $rh = $koneksi->query("SELECT * FROM penjualan WHERE tipe_transaksi='masuk' ORDER BY tanggal DESC, id DESC LIMIT 15");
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
                        <td class="col-c"><span class="bdg bdg-green">+<?= e(displayReceiptQuantity($row)) ?></span></td>
                        <td class="col-r mono">Rp <?= number_format($row['harga_beli'],0,',','.') ?> / <?= e($row['satuan_nota'] ?? $row['satuan']) ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:30px; color:var(--slate-400)">Belum ada nota masuk.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script defer src="assets/js/inbound.js"></script>
