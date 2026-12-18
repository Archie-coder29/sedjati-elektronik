<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php
$incoming = $view === 'scan_masuk';
$type = $incoming ? 'masuk' : 'keluar';
$suffix = $incoming ? 'masuk' : 'jual';
$draft = $_SESSION['receipt_draft'][$type] ?? null;
$scanIssue = receiptScanIssue();
$ready = $scanIssue === null;
?>

<div class="receipt-workspace">
<section class="card receipt-panel" aria-labelledby="receipt-upload-heading">
    <?php if ($draft): ?>
        <details class="receipt-replace">
            <summary id="receipt-upload-heading">Ganti lampiran nota</summary>
    <?php else: ?>
        <header class="receipt-heading">
            <h1 id="receipt-upload-heading">Lampirkan nota</h1>
            <p>Foto atau unggah seluruh nota dengan jelas. Rincian yang terbaca akan langsung mengisi formulir.</p>
        </header>
    <?php endif; ?>
    <form method="POST" action="index.php?view=<?= e($view) ?>" enctype="multipart/form-data" id="scan-upload" data-scan-in-place>
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="baca_nota_<?= e($suffix) ?>">
        <div class="receipt-methods">
            <label class="receipt-method receipt-method-upload">
                <span class="receipt-method-icon" aria-hidden="true"></span>
                <span>
                    <strong>Unggah Foto atau PDF</strong>
                    <small id="scan-file-formats">JPG, PNG, WebP, atau PDF · maksimal 5 MB</small>
                </span>
                <input type="file" id="scan-file" name="nota_fisik" class="receipt-file-input"
                       aria-label="Unggah Foto atau PDF" aria-describedby="scan-file-formats"
                       accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required>
            </label>
            <button class="receipt-method receipt-method-camera" type="button" id="scan-camera-open" hidden>
                <span class="receipt-method-icon" aria-hidden="true"></span>
                <span>
                    <strong id="scan-camera-label">Buka Kamera</strong>
                    <small>Ambil foto nota langsung</small>
                </span>
            </button>
            <input type="file" id="scan-native-camera" name="nota_kamera" accept="image/*" capture="environment" hidden>
        </div>
        <div class="scan-camera" id="scan-camera-panel" hidden>
            <div class="scan-camera-feed">
                <video id="scan-camera-video" autoplay playsinline muted aria-label="Pratinjau kamera nota"></video>
                <div id="scan-note-frame" class="scan-note-frame" aria-hidden="true"></div>
            </div>
            <div class="scan-camera-actions">
                <button class="btn btn-amber" type="button" id="scan-camera-take" disabled><?= $ready ? 'Ambil &amp; Scan' : 'Ambil Foto' ?></button>
                <button class="btn btn-ghost" type="button" id="scan-camera-close">Tutup Kamera</button>
            </div>
        </div>
        <p id="scan-upload-status" class="card-sub scan-upload-status" role="status"></p>
        <figure id="scan-selection" class="receipt-selection" hidden>
            <img id="scan-photo-preview" class="scan-photo-preview" alt="Pratinjau foto nota" hidden>
            <figcaption class="receipt-file-details">
                <div>
                    <div id="scan-file-name" class="receipt-file-name"></div>
                    <small id="scan-file-size"></small>
                </div>
                <button class="btn btn-ghost btn-sm" type="button" id="scan-remove-file">Hapus</button>
            </figcaption>
        </figure>
        <button class="btn btn-ghost btn-sm" type="button" id="scan-native-open" hidden>Kamera Perangkat</button>
        <?php if (!$ready): ?>
            <p class="receipt-notice"><?= e($scanIssue) ?> Pemilik toko bisa mengaktifkan pembacaan lewat Pengaturan Toko.</p>
        <?php endif; ?>
        <div class="receipt-actions">
            <button class="btn btn-ghost" type="submit" form="scan-manual" id="scan-manual-submit">Isi Manual</button>
            <button class="btn btn-slate" type="submit" id="scan-upload-submit" <?= $ready ? '' : 'disabled' ?>>
                <?= $draft ? 'Baca Ulang Nota' : 'Baca Nota' ?>
            </button>
        </div>
    </form>
    <?php if ($draft): ?></details><?php endif; ?>
    <form method="POST" id="scan-manual" <?= $draft ? 'data-confirm="Ganti draf ini dengan nota kertas baru?"' : '' ?>>
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="salin_nota_<?= e($suffix) ?>">
    </form>
</section>

<?php if ($draft):
    $stockItems = $koneksi->query('SELECT kode, nama, satuan, satuan_kemasan, isi_kemasan FROM barang WHERE aktif = 1 ORDER BY nama, kode');
    $codes = [];
    $names = [];
    $choices = $stockItems->fetch_all(MYSQLI_ASSOC);
    $productsByCode = array_column($choices, null, 'kode');
    foreach ($choices as $choice) {
        $codes[scanLookupKey($choice['kode'])] = $choice['kode'];
        $key = scanLookupKey($choice['nama']);
        $names[$key] = array_key_exists($key, $names) ? '' : $choice['kode'];
    }
    $rows = $draft['review'] ?? $draft['items'];
    if (!isset($draft['review'])) {
        $aliases = $incoming ? vendorAliases($koneksi, $draft['vendor'], $rows) : [];
        foreach ($rows as $index => &$row) {
            $codeMatch = $codes[scanLookupKey($row['source_code'] ?? '')] ?? '';
            $nameMatch = $names[scanLookupKey($row['name'] ?? '')] ?? '';
            $aliasMatch = $aliases[$index] ?? '';
            $candidates = array_unique(array_filter([$codeMatch, $nameMatch, $aliasMatch]));
            $row['code'] = count($candidates) === 1 ? reset($candidates) : '';
            if ($row['code'] !== '' && empty($row['unit']) && empty($row['source_unit'])) {
                $product = $productsByCode[$row['code']];
                if ($product['satuan'] !== 'cm' && !$product['satuan_kemasan']) {
                    $row['unit'] = $product['satuan'];
                }
            }
        }
        unset($row);
    }
    $renderLine = static function ($index, array $row) use ($incoming): void {
        $field = static fn (string $name): string => "lines[$index][$name]";
        $value = static fn (string $name): string => e($row[$name] ?? '');
        ?>
        <fieldset class="scan-line">
            <legend>Barang</legend>
            <?php if (!empty($row['source_code']) || !empty($row['source_unit'])): ?>
                <div class="scan-source"><?= e(implode(' · ', array_filter([$row['source_code'] ?? '', $row['source_unit'] ?? '']))) ?></div>
            <?php endif; ?>
            <input type="hidden" name="<?= $field('source_code') ?>" value="<?= $value('source_code') ?>">
            <input type="hidden" name="<?= $field('source_unit') ?>" value="<?= $value('source_unit') ?>">
            <div class="scan-fields">
                <?php if (!empty($row['name'])): ?>
                    <label><span class="form-label">Nama pada Nota</span>
                        <input class="form-input" name="<?= $field('name') ?>" value="<?= $value('name') ?>" readonly>
                    </label>
                <?php endif; ?>
                <label><span class="form-label">SKU Katalog</span>
                    <input class="form-input" list="scan-products" name="<?= $field('code') ?>" maxlength="20" value="<?= $value('code') ?>" <?= $incoming ? '' : 'required' ?>>
                </label>
                <label><span class="form-label">Jumlah</span>
                    <input class="form-input" name="<?= $field('qty') ?>" maxlength="20" inputmode="decimal" value="<?= $value('qty') ?>" required>
                </label>
                <label><span class="form-label">Satuan</span>
                    <select class="form-select" name="<?= $field('unit') ?>" required>
                        <option value="">Pilih</option>
                        <?php foreach ([...inventoryUnits(), 'm'] as $unit): ?>
                            <option value="<?= e($unit) ?>" <?= ($row['unit'] ?? '') === $unit ? 'selected' : '' ?>><?= e($unit) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><span class="form-label">Harga per Satuan (Rp)</span>
                    <input class="form-input" name="<?= $field('price') ?>" maxlength="10" inputmode="numeric" pattern="[0-9]+" value="<?= $value('price') ?>" required>
                </label>
                <label><span class="form-label">Nilai Akhir Baris (Rp)</span>
                    <input class="form-input" name="<?= $field('subtotal') ?>" maxlength="18" inputmode="numeric" pattern="[0-9]+" value="<?= $value('subtotal') ?>">
                </label>
            </div>
            <?php if ($incoming): ?>
                <details class="scan-new-product" <?= !empty($row['new_code']) ? 'open' : '' ?>>
                    <summary>Buat barang baru dari baris ini</summary>
                    <div class="scan-fields">
                        <label><span class="form-label">Kode SKU Baru</span><input class="form-input" name="<?= $field('new_code') ?>" maxlength="20" value="<?= $value('new_code') ?>"></label>
                        <label><span class="form-label">Nama Barang</span><input class="form-input" name="<?= $field('new_name') ?>" maxlength="150" value="<?= e($row['new_name'] ?? $row['name'] ?? '') ?>"></label>
                        <label><span class="form-label">Kategori</span><input class="form-input" name="<?= $field('new_category') ?>" maxlength="60" value="<?= $value('new_category') ?>"></label>
                        <label><span class="form-label">Satuan Stok</span>
                            <select class="form-select" name="<?= $field('new_unit') ?>">
                                <option value="">Pilih</option>
                                <?php foreach (inventoryUnits() as $unit): ?>
                                    <option value="<?= e($unit) ?>" <?= ($row['new_unit'] ?? '') === $unit ? 'selected' : '' ?>><?= e($unit) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><span class="form-label">Harga Jual (Rp)</span><input class="form-input" name="<?= $field('new_price') ?>" maxlength="10" inputmode="numeric" value="<?= $value('new_price') ?>"></label>
                        <label><span class="form-label">Stok Minimum</span><input class="form-input" name="<?= $field('new_minimum') ?>" maxlength="10" inputmode="numeric" value="<?= $value('new_minimum') ?>"></label>
                        <label><span class="form-label">Kemasan Beli</span>
                            <select class="form-select" name="<?= $field('new_package') ?>">
                                <option value="">Tanpa kemasan</option>
                                <?php foreach (packageUnits() as $unit): ?>
                                    <option value="<?= e($unit) ?>" <?= ($row['new_package'] ?? '') === $unit ? 'selected' : '' ?>><?= e($unit) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><span class="form-label">Isi per Kemasan</span><input class="form-input" name="<?= $field('new_package_count') ?>" maxlength="10" inputmode="numeric" value="<?= $value('new_package_count') ?>"></label>
                    </div>
                    <small>Kosongkan SKU Katalog jika membuat barang baru. Untuk kabel potong, isi stok minimum dan isi kemasan dalam cm. Harga jualnya per meter.</small>
                </details>
            <?php endif; ?>
            <button class="btn btn-ghost btn-sm" type="button" data-remove-receipt-line>Hapus Baris</button>
        </fieldset>
        <?php
    };
?>
<section class="card receipt-panel" id="rincian-nota">
    <div class="card-header">
        <div>
            <div class="card-title"><?= $draft['scanned'] ? 'Periksa Rincian Nota' : 'Isi Rincian Nota' ?></div>
            <div class="card-sub">Cocokkan barang, jumlah, harga, dan total dengan nota fisik.</div>
            <?php if (!empty($draft['needs_review'])): ?>
                <p class="receipt-notice"><strong>Perlu dicek.</strong> Lihat catatan pembacaan di bawah.</p>
            <?php endif; ?>
        </div>
    </div>
    <form method="POST">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="simpan_scan_<?= e($suffix) ?>">
        <input type="hidden" name="draft_token" value="<?= e($draft['token']) ?>">
        <div class="scan-fields">
            <label><span class="form-label">ID Transaksi</span>
                <input class="form-input" value="Otomatis saat disimpan" readonly>
            </label>
            <label><span class="form-label">Nomor Nota Fisik</span>
                <input class="form-input" name="number" maxlength="100" value="<?= e($draft['number']) ?>" placeholder="Opsional">
            </label>
            <label><span class="form-label">Tanggal Nota</span><input class="form-input" type="date" name="date" max="<?= date('Y-m-d') ?>" value="<?= e($draft['date']) ?>" required></label>
            <?php if ($incoming): ?>
                <label><span class="form-label">Vendor</span><input class="form-input" name="vendor" maxlength="150" value="<?= e($draft['vendor']) ?>" required></label>
            <?php endif; ?>
            <label><span class="form-label">Total Nota (Rp)</span>
                <input class="form-input" name="total" maxlength="18" inputmode="numeric" pattern="[0-9]+" value="<?= e($draft['total']) ?>" required>
                <?php if (!empty($draft['total_from_items']) && !isset($draft['review'])): ?>
                    <small>Total dijumlahkan dari nilai akhir tiap baris. Cocokkan dengan nota.</small>
                <?php endif; ?>
            </label>
        </div>
        <label class="form-group scan-notes">
            <span class="form-label">Catatan</span>
            <textarea class="form-input" name="notes" maxlength="255" rows="2"><?= e($draft['notes']) ?></textarea>
        </label>
        <p class="card-sub form-group">Nilai akhir baris boleh dikosongkan untuk dihitung dari jumlah dan harga. Jika ada diskon atau pajak, isi nilai akhir agar semua baris sesuai dengan total nota.</p>
        <datalist id="scan-products">
            <?php foreach ($choices as $choice): ?>
                <option value="<?= e($choice['kode']) ?>"><?= e($choice['nama'] . ' · ' . $choice['satuan'] . ($choice['satuan_kemasan'] ? ' · ' . $choice['satuan_kemasan'] . ' isi ' . $choice['isi_kemasan'] : '')) ?></option>
            <?php endforeach; ?>
        </datalist>
        <div id="scan-receipt-lines"><?php foreach ($rows as $index => $row) $renderLine($index, $row); ?></div>
        <template id="scan-line-template"><?php $renderLine('NEW', []); ?></template>
        <button class="btn btn-ghost" id="add-scan-line" type="button">Tambah Baris</button>
        <label class="scan-confirm"><input type="checkbox" name="confirm" value="1" required> Rincian sudah sesuai dengan nota fisik.</label>
        <button class="btn btn-green" type="submit">Simpan Nota</button>
    </form>
</section>
<?php endif; ?>
</div>
<script defer src="<?= e(assetUrl('assets/js/receipt-scan.js')) ?>"></script>
<script defer src="<?= e(assetUrl('assets/js/receipt-camera.js')) ?>"></script>
