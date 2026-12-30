<?php

require_once __DIR__ . '/penjualan.php';
require_once __DIR__ . '/katalog.php';

function readInboundReceipt(mysqli $db): void
{
    startReceiptDraft($db, 'masuk', true);
}

function readSaleReceipt(mysqli $db): void
{
    startReceiptDraft($db, 'keluar', true);
}

function startInboundPaperReceipt(mysqli $db): void
{
    startReceiptDraft($db, 'masuk', false);
}

function startSalePaperReceipt(mysqli $db): void
{
    startReceiptDraft($db, 'keluar', false);
}

function startReceiptDraft(mysqli $db, string $type, bool $scan): void
{
    if ($scan) {
        $issue = receiptScanIssue();
        if ($issue !== null) {
            throw new DomainException($issue);
        }
        $upload = $_FILES['nota_fisik'] ?? [];
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $upload = $_FILES['nota_kamera'] ?? $upload;
        }
        $upload = scanUpload($upload);
        if (scannedReceiptAlreadySaved($db, $upload['hash'])) {
            throw new DomainException('File nota ini sudah tercatat.');
        }
        $receipt = readGeminiReceipt($db, $upload, $type);
        $receipt['hash'] = $upload['hash'];
        $receipt['token'] = bin2hex(random_bytes(16));
        $receipt['scanned'] = true;
    } else {
        $receipt = blankReceiptDraft();
    }
    $_SESSION['receipt_draft'][$type] = $receipt;
}

function receiptMoney(string $value, int $maximum = PHP_INT_MAX): int
{
    if (preg_match('/\A[0-9]{1,3}(?:\.[0-9]{3})+\z/', $value)) {
        $value = str_replace('.', '', $value);
    }
    if (!preg_match('/\A[0-9]{1,18}\z/', $value) || (int) $value > $maximum) {
        throw new DomainException('Isi nominal rupiah dengan angka bulat yang valid.');
    }
    return (int) $value;
}

function receiptInput(array $source, string $field, int $maximum): string
{
    $value = $source[$field] ?? '';
    if (!is_string($value) || !lengthAtMost(trim($value), $maximum)) {
        throw new DomainException('Ada isian nota yang terlalu panjang. Periksa kembali formulir.');
    }
    return trim($value);
}

function saveInboundScan(mysqli $db, array $user): void
{
    saveReceiptDraft($db, $user, 'masuk');
}

function saveSaleScan(mysqli $db, array $user): void
{
    saveReceiptDraft($db, $user, 'keluar');
}

function saveReceiptDraft(mysqli $db, array $user, string $type): void
{
    $draft = $_SESSION['receipt_draft'][$type] ?? null;
    if (!$draft || !hash_equals($draft['token'], postText('draft_token'))) {
        throw new DomainException('Draf nota sudah berubah atau selesai disimpan. Muat ulang halaman.');
    }
    $rows = $_POST['lines'] ?? [];
    if (!is_array($rows) || !$rows || count($rows) > 50) {
        throw new DomainException('Isi 1 sampai 50 baris barang.');
    }
    $rows = array_values($rows);
    $draft['number'] = receiptInput($_POST, 'number', 100);
    $draft['date'] = receiptInput($_POST, 'date', 10);
    $draft['vendor'] = receiptInput($_POST, 'vendor', 150);
    $draft['notes'] = receiptInput($_POST, 'notes', 255);
    $draft['total'] = receiptInput($_POST, 'total', 23);
    if ($type === 'keluar') {
        $draft['buyer'] = receiptInput($_POST, 'buyer', 150);
        $draft['payment'] = receiptInput($_POST, 'payment', 16);
    }
    $draft['review'] = [];
    $limits = [
        'code' => 20, 'name' => 150, 'source_code' => 100, 'qty' => 20,
        'unit' => 8, 'source_unit' => 24, 'price' => 18, 'subtotal' => 23,
        'new_code' => 20, 'new_name' => 150, 'new_category' => 60, 'new_unit' => 8,
        'new_price' => 10, 'new_minimum' => 10, 'new_package' => 8, 'new_package_count' => 10,
    ];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            throw new DomainException('Format baris barang tidak valid.');
        }
        $clean = [];
        foreach ($limits as $field => $length) {
            $clean[$field] = receiptInput($row, $field, $length);
        }
        $draft['review'][] = $clean;
    }
    $_SESSION['receipt_draft'][$type] = $draft;

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $draft['date']);
    if (!$date || $date->format('Y-m-d') !== $draft['date'] || $draft['date'] > date('Y-m-d') || $draft['date'] < '1900-01-01') {
        throw new DomainException('Masukkan tanggal nota yang lengkap dan tidak melebihi hari ini.');
    }
    if ($type === 'masuk' && $draft['vendor'] === '') {
        throw new DomainException('Isi nama vendor pada nota masuk.');
    }
    if ($type === 'keluar' && $draft['payment'] !== '' && !isset(receiptPayments()[$draft['payment']])) {
        throw new DomainException('Pilih metode pembayaran yang tersedia.');
    }
    if (postText('confirm') !== '1') {
        throw new DomainException('Pastikan rincian sudah sesuai dengan nota fisik sebelum menyimpan.');
    }
    $source = [
        'date' => $date->format('Y-m-d H:i:s'),
        'number' => $draft['number'],
        'hash' => $draft['hash'],
        'notes' => $draft['notes'],
        'total' => $type === 'keluar' && !$draft['scanned'] && $draft['total'] === '' ? null : receiptMoney($draft['total']),
        'user' => $user['username'],
        'buyer' => ($draft['buyer'] ?? '') ?: null,
        'payment' => ($draft['payment'] ?? '') ?: null,
    ];

    $items = [];
    foreach ($draft['review'] as $index => $row) {
        $item = [
            'code' => $row['code'], 'qty' => $row['qty'], 'unit' => $row['unit'],
            'price' => receiptMoney($row['price'], 2147483647),
            'subtotal' => $row['subtotal'] === '' ? null : receiptMoney($row['subtotal']),
        ];
        if ($type === 'masuk' && $row['new_code'] !== '') {
            if ($item['code'] !== '') {
                throw new DomainException('Pilih SKU katalog atau isi data SKU baru pada baris yang sama.');
            }
            $item['code'] = $row['new_code'];
            $item['new_product'] = [
                'kode' => $row['new_code'], 'nama' => $row['new_name'], 'kategori' => $row['new_category'],
                'satuan' => $row['new_unit'], 'harga' => $row['new_price'], 'stok' => '0',
                'min_stok' => $row['new_minimum'], 'satuan_kemasan' => $row['new_package'],
                'isi_kemasan' => $row['new_package_count'],
            ];
        }
        if ($item['code'] === '' || $item['unit'] === '' || $item['qty'] === '') {
            $lineNumber = $index + 1;
            throw new DomainException("Lengkapi SKU, jumlah, dan satuan pada baris $lineNumber.");
        }
        if ($type === 'masuk' && $draft['scanned']) {
            $item['alias'] = ['source_code' => $row['source_code'], 'name' => $row['name']];
        }
        $items[] = $item;
    }
    if ($type === 'masuk') {
        recordInbound($db, $items, $draft['vendor'], '', $source);
    } else {
        recordSale($db, $user, $items, $draft['notes'], $source);
    }
    unset($_SESSION['receipt_draft'][$type]);
}
