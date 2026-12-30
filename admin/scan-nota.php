<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php
$incoming = $view === 'scan_masuk';
$type = $incoming ? 'masuk' : 'keluar';
$suffix = $incoming ? 'masuk' : 'jual';
$draft = $_SESSION['receipt_draft'][$type] ??= blankReceiptDraft();
$canReset = $draft['scanned'] || isset($draft['review']);
$scanIssue = receiptScanIssue();
$ready = $scanIssue === null;
$scanTitle = $incoming ? 'Foto atau Pilih File Nota Vendor' : 'Foto atau Pilih File Nota Penjualan';
$moneyPattern = '[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+';
?>

<div class="receipt-workspace <?= $incoming ? 'receipt-incoming' : 'receipt-sale' ?>">
<section class="card receipt-panel receipt-upload-panel" aria-labelledby="receipt-upload-heading">
    <form method="POST" action="index.php?view=<?= e($view) ?>" enctype="multipart/form-data" id="scan-upload" data-scan-in-place>
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="baca_nota_<?= e($suffix) ?>">
        <div class="receipt-upload-intro">
            <div>
                <h2 class="card-title" id="receipt-upload-heading"><?= e($scanTitle) ?></h2>
                <p class="card-sub" id="scan-file-formats">JPG, PNG, WebP, atau PDF · maksimal 5 MB</p>
                <div class="receipt-methods">
                    <button class="btn btn-amber" type="button" id="scan-camera-open" hidden>
                        <span class="material-symbols-outlined" aria-hidden="true">photo_camera</span>
                        <span id="scan-camera-label">Foto Nota</span>
                    </button>
                    <label class="btn btn-ghost receipt-file-button">
                        <span class="material-symbols-outlined" aria-hidden="true">upload_file</span> Pilih File Nota
                        <input type="file" id="scan-file" name="nota_fisik" class="receipt-file-input"
                               aria-label="Pilih File Nota" aria-describedby="scan-file-formats"
                               accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required>
                    </label>
                    <input type="file" id="scan-native-camera" name="nota_kamera" accept="image/*" capture="environment" hidden>
                </div>
            </div>
            <?php if ($draft['scanned']): ?>
                <div class="receipt-scan-result">
                    <span class="material-symbols-outlined" aria-hidden="true">fact_check</span>
                    <div><strong>Nota Terbaca</strong><small><?= count($draft['items']) ?> baris barang terdeteksi</small></div>
                </div>
            <?php endif; ?>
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
            <?php if ($canReset): ?>
                <button class="btn btn-ghost" type="submit" form="scan-manual" id="scan-manual-submit">Nota Baru</button>
            <?php endif; ?>
            <button class="btn btn-slate" type="submit" id="scan-upload-submit" <?= $ready ? '' : 'disabled' ?>>
                <?= $draft['scanned'] ? 'Baca Ulang Nota' : 'Baca Nota' ?>
            </button>
        </div>
    </form>
    <form method="POST" id="scan-manual" data-confirm="Ganti draf ini dengan nota baru?">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="salin_nota_<?= e($suffix) ?>">
    </form>
</section>

<?php
    $stockItems = $koneksi->query('SELECT kode, nama, harga, stok, satuan, satuan_kemasan, isi_kemasan FROM barang WHERE aktif = 1 ORDER BY nama, kode');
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
            $confirmedName = $nameMatch !== '' || $aliasMatch !== '' || empty($row['name']);
            $row['code'] = count($candidates) === 1 && $confirmedName ? reset($candidates) : '';
            $catalogCode = $codes[scanLookupKey($row['catalog_code'] ?? '')] ?? '';
            if ($row['code'] !== '' || $catalogCode === '' || count($candidates) > 1) {
                continue;
            }
            $strength = receiptCatalogSimilarity($row['name'] ?? '', $productsByCode[$catalogCode]['nama'], $choices);
            if ($strength === '') {
                continue;
            }
            if ($strength === 'clear' && !empty($row['catalog_clear']) && ($codeMatch === '' || $codeMatch === $catalogCode)) {
                $row['code'] = $catalogCode;
                $row['matched_by_ai'] = true;
            } else {
                $row['suggested_code'] = $catalogCode;
            }
        }
        unset($row);
    }
    $renderProducts = static function (string $selected) use ($choices, $productsByCode): void { ?>
        <option value="">Pilih barang</option>
        <?php if ($selected !== '' && !isset($productsByCode[$selected])): ?>
            <option value="<?= e($selected) ?>" selected><?= e($selected) ?> (tidak aktif)</option>
        <?php endif; ?>
        <?php foreach ($choices as $choice): ?>
            <option value="<?= e($choice['kode']) ?>" <?= $selected === $choice['kode'] ? 'selected' : '' ?>><?= e($choice['nama'] . ' · ' . $choice['kode']) ?></option>
        <?php endforeach; ?>
    <?php };
    $draftWasScanned = $draft['scanned'];
    $renderLine = static function ($index, array $row) use ($incoming, $productsByCode, $moneyPattern, $renderProducts, $draftWasScanned): void {
        $field = static fn (string $name): string => "lines[$index][$name]";
        $value = static fn (string $name): string => e($row[$name] ?? '');
        $selected = $row['code'] ?? '';
        $product = $productsByCode[$selected] ?? null;
        $listedUnit = $row['unit'] ?? '';
        $sourceUnit = $row['source_unit'] ?? '';
        $unitOptions = $product ? receiptUnitOptions($product) : [];
        $selectedUnit = $product ? receiptCatalogUnit($listedUnit, $product['satuan']) : '';
        if ($listedUnit === '' && $sourceUnit === '' && count($unitOptions) === 1) {
            $selectedUnit = array_key_first($unitOptions);
        }
        $noticeId = 'scan-line-note-' . $index;
        ?>
        <fieldset class="scan-line">
            <legend class="receipt-visually-hidden" data-line-legend>Barang</legend>
            <input type="hidden" name="<?= $field('source_code') ?>" value="<?= $value('source_code') ?>">
            <input type="hidden" name="<?= $field('source_unit') ?>" value="<?= $value('source_unit') ?>">
            <div class="receipt-row">
                <span class="receipt-row-number" data-row-number aria-hidden="true"><?= is_int($index) ? $index + 1 : '' ?></span>
                <?php if ($incoming): ?>
                    <label class="receipt-item-name"><span class="receipt-cell-label">Nama Barang di Nota</span>
                        <input class="form-input" name="<?= $field('name') ?>" maxlength="150" value="<?= $value('name') ?>" placeholder="Nama pada nota" data-receipt-name>
                    </label>
                    <label class="receipt-catalog-field"><span class="receipt-cell-label">Barang di Katalog</span>
                        <select class="form-select" name="<?= $field('code') ?>" aria-describedby="<?= e($noticeId) ?>" data-receipt-product>
                            <?php $renderProducts($selected); ?>
                        </select>
                    </label>
                <?php else: ?>
                    <label class="receipt-item-name"><span class="receipt-cell-label">Nama Barang</span>
                        <select class="form-select" name="<?= $field('code') ?>" aria-describedby="<?= e($noticeId) ?>" required data-receipt-product>
                            <?php $renderProducts($selected); ?>
                        </select>
                        <input type="hidden" name="<?= $field('name') ?>" value="<?= $value('name') ?>" data-receipt-name>
                        <?php if (!empty($row['name']) && $row['name'] !== ($product['nama'] ?? null)): ?>
                            <small>Pada nota: <?= $value('name') ?></small>
                        <?php endif; ?>
                        <small data-receipt-stock <?= $product ? '' : 'hidden' ?>><?= $product ? 'Sisa stok: ' . e(displayStock($product['stok'], $product['satuan'])) : '' ?></small>
                    </label>
                <?php endif; ?>
                <div>
                    <label class="receipt-cell-label" for="scan-qty-<?= e((string) $index) ?>">Jumlah</label>
                    <div class="receipt-stepper">
                        <button class="btn btn-ghost" type="button" data-qty-change="-1" aria-label="Kurangi jumlah">−</button>
                        <input class="form-input" id="scan-qty-<?= e((string) $index) ?>" name="<?= $field('qty') ?>" maxlength="20" inputmode="decimal" value="<?= $value('qty') ?>" required data-receipt-qty>
                        <button class="btn btn-ghost" type="button" data-qty-change="1" aria-label="Tambah jumlah">+</button>
                    </div>
                </div>
                <label><span class="receipt-cell-label">Satuan</span>
                    <select class="form-select" name="<?= $field('unit') ?>" aria-describedby="<?= e($noticeId) ?>" required
                            data-receipt-unit data-listed-unit="<?= e($listedUnit) ?>" data-note-unit="<?= e($sourceUnit) ?>"
                            data-scanned-row="<?= $row !== [] && $draftWasScanned ? '1' : '0' ?>">
                        <option value="">Pilih satuan</option>
                        <?php foreach ($unitOptions as $unit => $label): ?>
                            <option value="<?= e($unit) ?>" <?= $selectedUnit === $unit ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><span class="receipt-cell-label">Harga Satuan (Rp)</span>
                    <input class="form-input receipt-money" name="<?= $field('price') ?>" maxlength="13" inputmode="numeric" pattern="<?= e($moneyPattern) ?>" value="<?= $value('price') ?>" required data-receipt-price>
                </label>
                <label><span class="receipt-cell-label">Subtotal (Rp)</span>
                    <input class="form-input receipt-money receipt-subtotal" name="<?= $field('subtotal') ?>" maxlength="23" inputmode="numeric" pattern="<?= e($moneyPattern) ?>" value="<?= $value('subtotal') ?>" data-receipt-subtotal>
                </label>
                <button class="btn btn-ghost receipt-remove" type="button" data-remove-receipt-line>
                    <span class="material-symbols-outlined" aria-hidden="true">delete</span> Hapus
                </button>
            </div>
            <?php if (!empty($row['source_code']) || !empty($row['source_unit'])): ?>
                <div class="scan-source">Pada nota: <?= e(implode(' · ', array_filter([$row['source_code'] ?? '', $row['source_unit'] ?? '']))) ?></div>
            <?php endif; ?>
            <?php if (!empty($row['matched_by_ai'])): ?>
                <p class="scan-source" data-receipt-ai-match="<?= e($selected) ?>">Barang katalog dipilih oleh AI.</p>
            <?php elseif (!empty($row['suggested_code'])):
                $suggested = $productsByCode[$row['suggested_code']]; ?>
                <div class="scan-source receipt-ai-suggestion" data-receipt-suggestion>
                    <span>Saran AI: <?= e($suggested['nama'] . ' · ' . $suggested['kode']) ?></span>
                    <button class="btn btn-ghost btn-sm" type="button" data-use-receipt-suggestion="<?= e($suggested['kode']) ?>">Pakai Saran</button>
                </div>
            <?php endif; ?>
            <p class="receipt-line-notice" id="<?= e($noticeId) ?>" data-receipt-line-notice hidden></p>
            <?php if ($incoming): ?>
                <details class="scan-new-product" <?= !empty($row['new_code']) ? 'open' : '' ?>>
                    <summary>Buat barang baru dari baris ini</summary>
                    <div class="scan-fields">
                        <label><span class="form-label">Kode SKU Baru</span><input class="form-input" name="<?= $field('new_code') ?>" maxlength="20" value="<?= $value('new_code') ?>" data-new-receipt-code></label>
                        <label><span class="form-label">Nama Barang</span><input class="form-input" name="<?= $field('new_name') ?>" maxlength="150" value="<?= e($row['new_name'] ?? $row['name'] ?? '') ?>"></label>
                        <label><span class="form-label">Kategori</span><input class="form-input" name="<?= $field('new_category') ?>" maxlength="60" value="<?= $value('new_category') ?>"></label>
                        <label><span class="form-label">Satuan Stok</span>
                            <select class="form-select" name="<?= $field('new_unit') ?>" data-new-receipt-unit>
                                <option value="">Pilih</option>
                                <?php foreach (inventoryUnits() as $unit): ?>
                                    <option value="<?= e($unit) ?>" <?= ($row['new_unit'] ?? '') === $unit ? 'selected' : '' ?>><?= e($unit) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><span class="form-label">Harga Jual (Rp)</span><input class="form-input" name="<?= $field('new_price') ?>" maxlength="10" inputmode="numeric" value="<?= $value('new_price') ?>"></label>
                        <label><span class="form-label">Stok Minimum</span><input class="form-input" name="<?= $field('new_minimum') ?>" maxlength="10" inputmode="numeric" value="<?= $value('new_minimum') ?>"></label>
                        <label><span class="form-label">Kemasan Beli</span>
                            <select class="form-select" name="<?= $field('new_package') ?>" data-new-receipt-package>
                                <option value="">Tanpa kemasan</option>
                                <?php foreach (packageUnits() as $unit): ?>
                                    <option value="<?= e($unit) ?>" <?= ($row['new_package'] ?? '') === $unit ? 'selected' : '' ?>><?= e($unit) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><span class="form-label">Isi per Kemasan</span><input class="form-input" name="<?= $field('new_package_count') ?>" maxlength="10" inputmode="numeric" value="<?= $value('new_package_count') ?>" data-new-receipt-package-size></label>
                    </div>
                    <small>Kosongkan SKU Katalog jika membuat barang baru. Untuk kabel potong, isi stok minimum dan isi kemasan dalam cm. Harga jualnya per meter.</small>
                </details>
            <?php endif; ?>
        </fieldset>
        <?php
    };
?>
    <form method="POST" id="rincian-nota">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="simpan_scan_<?= e($suffix) ?>">
        <input type="hidden" name="draft_token" value="<?= e($draft['token']) ?>">
        <section class="card receipt-panel" aria-labelledby="receipt-info-heading">
            <div class="receipt-section-heading">
                <h2 class="card-title" id="receipt-info-heading"><?= $incoming ? 'Informasi Header Nota' : 'Informasi Pembeli &amp; Pembayaran' ?></h2>
                <p class="card-sub"><?= $incoming ? 'Cocokkan data pembelian dengan nota fisik.' : 'Isi nama pembeli dan pilih cara pelanggan membayar.' ?></p>
                <?php if (!empty($draft['needs_review'])): ?>
                    <p class="receipt-notice"><strong>Perlu dicek.</strong> Lihat catatan pembacaan di bawah.</p>
                <?php endif; ?>
            </div>
            <?php if (!$incoming):
                $payment = $draft['payment'] ?? ($draft['scanned'] ? '' : 'tunai');
                $paymentIcons = ['tunai' => 'payments', 'transfer' => 'account_balance', 'qris' => 'qr_code_2'];
            ?>
                <div class="receipt-info-grid receipt-buyer-grid">
                    <label><span class="form-label">Nama Pembeli</span>
                        <input class="form-input" name="buyer" maxlength="150" value="<?= e($draft['buyer'] ?? '') ?>" placeholder="Umum / Cash">
                    </label>
                    <label><span class="form-label">Tanggal Nota</span>
                        <input class="form-input" type="date" name="date" max="<?= date('Y-m-d') ?>" value="<?= e($draft['date']) ?>" required>
                    </label>
                </div>
                <fieldset class="receipt-payment">
                    <legend class="form-label">Metode Pembayaran</legend>
                    <div class="receipt-payment-options">
                        <?php foreach (receiptPayments() as $method => $label): ?>
                            <label class="receipt-payment-option">
                                <input type="radio" name="payment" value="<?= e($method) ?>" <?= $payment === $method ? 'checked' : '' ?> required>
                                <span class="material-symbols-outlined" aria-hidden="true"><?= e($paymentIcons[$method]) ?></span>
                                <strong><?= e($label) ?></strong>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <details class="receipt-paper-details" <?= $draft['scanned'] || $draft['number'] !== '' || $draft['total'] !== '' || $draft['notes'] !== '' ? 'open' : '' ?>>
                    <summary>Detail Nota Fisik</summary>
            <?php endif; ?>
            <div class="receipt-info-grid">
                <label><span class="form-label">ID Transaksi</span>
                    <input class="form-input receipt-readonly" value="Otomatis" readonly>
                </label>
                <label><span class="form-label">No. Nota Fisik</span>
                    <input class="form-input" name="number" maxlength="100" value="<?= e($draft['number']) ?>" placeholder="Opsional">
                </label>
                <?php if ($incoming): ?>
                    <label><span class="form-label">Tanggal Nota</span>
                        <input class="form-input" type="date" name="date" max="<?= date('Y-m-d') ?>" value="<?= e($draft['date']) ?>" required>
                    </label>
                    <label class="receipt-vendor-field"><span class="form-label">Nama Vendor</span>
                        <input class="form-input" name="vendor" maxlength="150" value="<?= e($draft['vendor']) ?>" required>
                    </label>
                <?php endif; ?>
                <label class="receipt-paper-total-field"><span class="form-label">Total Nota (Rp)</span>
                    <input class="form-input receipt-money" id="receipt-paper-total" name="total" maxlength="23" inputmode="numeric" pattern="<?= e($moneyPattern) ?>" value="<?= e($draft['total']) ?>" <?= $incoming || $draft['scanned'] ? 'required' : '' ?>>
                    <?php if (!empty($draft['total_from_items']) && !isset($draft['review'])): ?>
                        <small>Cocokkan total awal ini dengan nota fisik.</small>
                    <?php endif; ?>
                </label>
                <label class="receipt-notes-field"><span class="form-label">Catatan</span>
                    <textarea class="form-input" name="notes" maxlength="255" rows="2" placeholder="Diskon, pajak, atau ongkos kirim"><?= e($draft['notes']) ?></textarea>
                </label>
            </div>
            <?php if (!$incoming): ?></details><?php endif; ?>
        </section>
        <section class="card receipt-panel" aria-labelledby="receipt-lines-heading">
            <div class="receipt-section-heading receipt-lines-heading">
                <h2 class="card-title" id="receipt-lines-heading"><?= $incoming ? 'Daftar Barang di Nota' : 'Daftar Barang Terjual' ?></h2>
                <p class="card-sub">Pilih barang di katalog untuk melihat satuan yang tersedia.</p>
            </div>
            <datalist id="scan-products">
                <?php foreach ($choices as $choice): ?>
                    <option value="<?= e($choice['kode']) ?>" data-name="<?= e($choice['nama']) ?>" data-price="<?= (int) $choice['harga'] ?>"
                            data-base-unit="<?= e($choice['satuan']) ?>" data-unit="<?= e(sellingUnit($choice['satuan'])) ?>"
                            data-units="<?= e(json_encode(receiptUnitOptions($choice), JSON_THROW_ON_ERROR)) ?>"
                            data-stock="<?= e(displayStock($choice['stok'], $choice['satuan'])) ?>"><?= e($choice['nama']) ?></option>
                <?php endforeach; ?>
            </datalist>
            <div class="receipt-table">
                <div class="receipt-row receipt-row-head" aria-hidden="true">
                    <span>No.</span><span><?= $incoming ? 'Nama Barang di Nota' : 'Nama Barang' ?></span>
                    <?php if ($incoming): ?><span>Barang di Katalog</span><?php endif; ?>
                    <span>Jumlah</span><span>Satuan</span><span>Harga Satuan (Rp)</span><span>Subtotal (Rp)</span><span>Aksi</span>
                </div>
                <div id="scan-receipt-lines"><?php foreach ($rows as $index => $row) $renderLine($index, $row); ?></div>
            </div>
            <template id="scan-line-template"><?php $renderLine('NEW', []); ?></template>
            <button class="btn btn-ghost receipt-add" id="add-scan-line" type="button">
                <span class="material-symbols-outlined" aria-hidden="true">add_circle</span> <?= $incoming ? 'Tambah Baris Barang' : 'Tambah Barang' ?>
            </button>
            <?php if ($draft['scanned']): ?>
                <label class="scan-confirm"><input type="checkbox" name="confirm" value="1" required> Rincian sudah sesuai dengan nota fisik.</label>
            <?php else: ?>
                <input type="hidden" name="confirm" value="1">
            <?php endif; ?>
        </section>
        <div class="receipt-summary">
            <div class="receipt-summary-totals">
                <?php if ($incoming): ?>
                    <div><span>Total Nota Fisik</span><strong id="receipt-total-printed">—</strong></div>
                <?php endif; ?>
                <div><span><?= $incoming ? 'Total Hitungan Barang' : 'Total Tagihan' ?></span><strong id="receipt-total-calculated">—</strong></div>
                <span id="receipt-balance" class="bdg" role="status" hidden></span>
                <span id="receipt-review-count" class="bdg bdg-amber" role="status" hidden></span>
            </div>
            <button class="btn <?= $incoming ? 'btn-amber' : 'btn-green' ?>" type="submit">
                <span class="material-symbols-outlined" aria-hidden="true"><?= $incoming ? 'save' : 'check_circle' ?></span>
                <?= $incoming ? 'Simpan Pembelian' : 'Simpan Penjualan' ?>
            </button>
        </div>
    </form>
</div>
<script defer src="<?= e(assetUrl('assets/js/receipt-scan.js')) ?>"></script>
<script defer src="<?= e(assetUrl('assets/js/receipt-camera.js')) ?>"></script>
