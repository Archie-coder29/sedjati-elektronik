<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<div class="col-2">

    <!-- FORM KASIR: Keranjang Multi-Item -->
    <div class="card mb-0">
        <div class="card-header" style="margin-bottom:16px">
            <div>
                <div class="card-title">Nota Penjualan Baru</div>
                <div class="card-sub">Tambah beberapa item sekaligus dalam satu nota</div>
            </div>
            <a class="btn btn-ghost btn-sm" href="?view=scan_jual">Unggah atau Scan Nota</a>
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
                        echo "<option value='" . e($b['kode']) . "' data-harga='" . (int) $b['harga']
                            . "' data-stok='" . (int) $b['stok'] . "' data-min='" . (int) $b['min_stok'] . "' data-nama='" . e($b['nama'])
                            . "' data-unit='" . e(sellingUnit($b['satuan'])) . "' data-stock-label='" . e(displayStock($b['stok'], $b['satuan']))
                            . "'>" . e($b['nama']) . " · Rp " . number_format($b['harga'], 0, ',', '.') . ' / ' . e(sellingUnit($b['satuan']))
                            . ' (Sisa: ' . e(displayStock($b['stok'], $b['satuan'])) . "){$warn}</option>";
                    }
                    if ($kat_prev != '') echo "</optgroup>";
                    ?>
                </select>
            </div>
            <div style="display:flex; gap:10px; align-items:flex-end;">
                <div style="flex:1">
                    <label class="form-label" for="input_qty" id="label_qty">Jumlah</label>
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
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="simpan_penjualan">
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

            <button type="submit" id="btn_simpan"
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
                <div class="card-sub">Klik baris untuk memilih barang</div>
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
                    <tr style="cursor:pointer" data-kode="<?= e($row['kode']) ?>"
                        title="Klik untuk pilih barang ini">
                        <td class="fw-bold"><?= htmlspecialchars($row['nama']) ?></td>
                        <td><span class="bdg bdg-sky" style="font-size:11px"><?= htmlspecialchars($row['kategori']) ?></span></td>
                        <td class="col-r mono">Rp <?= number_format($row['harga'],0,',','.') ?> / <?= e(sellingUnit($row['satuan'])) ?></td>
                        <td class="col-c">
                            <?php if ($habis): ?>
                                <span class="bdg bdg-slate">0 — Habis</span>
                            <?php elseif ($kritis): ?>
                                <span class="bdg bdg-red">⚠ <?= e(displayStock($row['stok'], $row['satuan'])) ?></span>
                            <?php else: ?>
                                <span class="bdg bdg-green"><?= e(displayStock($row['stok'], $row['satuan'])) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script defer src="assets/js/kasir.js"></script>
