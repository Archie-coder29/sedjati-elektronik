<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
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
                            <?= e(displayStock($row['stok'], $row['satuan'])) ?>
                        </span>
                    </td>
                    <td class="col-c" style="font-size:12px; color:var(--slate-400)">min. <?= e(displayStock($row['min_stok'], $row['satuan'])) ?></td>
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
                    <td class="col-r mono">Rp <?= number_format($row['harga'],0,',','.') ?> / <?= e(sellingUnit($row['satuan'])) ?></td>
                    <td class="col-c">
                        <button type="button" class="btn btn-ghost btn-sm" data-reorder
                                data-code="<?= e($row['kode']) ?>" data-name="<?= e($row['nama']) ?>"
                                data-minimum="<?= (int) $row['min_stok'] ?>" data-lead="<?= e($row['hari_tunggu']) ?>"
                                data-unit="<?= e($row['satuan']) ?>">Atur Kulakan</button>
                        <form method="POST" data-confirm="<?= $aktif ? 'Nonaktifkan barang ini?' : '' ?>">
                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="ubah_status_barang">
                            <input type="hidden" name="kode" value="<?= e($row['kode']) ?>">
                            <input type="hidden" name="aktif" value="<?= $aktif ? '0' : '1' ?>">
                            <button type="submit" class="btn <?= $aktif ? 'btn-ghost' : 'btn-green' ?> btn-sm">
                                <?= $aktif ? '✖ Nonaktif' : '✔ Aktifkan' ?>
                            </button>
                        </form>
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
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="tambah_barang">
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Kode SKU</label>
                    <input type="text" name="kode" class="form-input" placeholder="LMP-020" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Stok Awal</label>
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
                <label class="form-label" for="satuan-barang">Satuan Stok</label>
                <select name="satuan" id="satuan-barang" class="form-select">
                    <?php foreach (inventoryUnits() as $satuan): ?>
                    <option value="<?= e($satuan) ?>"><?= e($satuan) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Gunakan cm untuk kabel potong. Isi stok awal, batas minimum, dan isi kemasan dalam cm. Harga jual dicatat per meter.</small>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="kemasan-barang">Kemasan Beli (opsional)</label>
                    <select name="satuan_kemasan" id="kemasan-barang" class="form-select">
                        <option value="">Tanpa kemasan</option>
                        <?php foreach (packageUnits() as $satuan): ?>
                        <option value="<?= e($satuan) ?>"><?= e($satuan) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="isi-kemasan">Isi per Kemasan</label>
                    <input type="number" name="isi_kemasan" id="isi-kemasan" class="form-input" min="1" max="2147483647">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Harga Jual per Satuan (Rp)</label>
                <input type="number" name="harga" class="form-input" placeholder="0" min="0" required>
            </div>
            <div style="display:flex; gap:10px; margin-top:4px;">
                <button type="submit" class="btn btn-amber" style="flex:1">
                    <span class="material-symbols-outlined">save</span> Simpan ke Katalog
                </button>
                <button type="button" onclick="document.getElementById('modalTambah').classList.remove('show')" class="btn btn-ghost">Batal</button>
            </div>
        </form>
    </div>
</div>

<div id="modalKulakan" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title">Atur Kulakan</div>
            <button type="button" id="tutup-kulakan" class="toast-close" aria-label="Tutup">✕</button>
        </div>
        <form method="POST" id="form-kulakan">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="ubah_kulakan">
            <input type="hidden" name="kode">
            <p id="nama-kulakan" class="form-group"></p>
            <label class="scan-notes form-group">
                <span id="label-minimum" class="form-label">Stok Minimum</span>
                <input type="number" name="min_stok" class="form-input" min="1" max="2147483647" required>
            </label>
            <label class="scan-notes form-group">
                <span class="form-label">Waktu Tunggu Vendor (Hari)</span>
                <input type="number" name="hari_tunggu" class="form-input" min="0" max="365">
                <small>Kosongkan jika waktu tunggu belum diketahui.</small>
            </label>
            <button class="btn btn-amber" type="submit">Simpan Pengaturan</button>
        </form>
    </div>
</div>

<script defer src="assets/js/stok.js"></script>
