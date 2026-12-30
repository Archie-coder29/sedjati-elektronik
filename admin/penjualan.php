<?php

function nextReceiptNumber(mysqli $db, string $prefix): string
{
    $counter = $db->prepare('INSERT IGNORE INTO nota_nomor (prefix, nomor) VALUES (?, 0)');
    $counter->bind_param('s', $prefix);
    $counter->execute();

    if ($counter->affected_rows === 1) {
        $pattern = '^' . $prefix . '-[0-9]+$';
        $previous = $db->prepare("SELECT COALESCE(MAX(nomor), 0) FROM (
            SELECT MAX(CAST(SUBSTRING(no_nota, 5) AS UNSIGNED)) AS nomor FROM nota WHERE no_nota REGEXP ?
            UNION ALL
            SELECT MAX(CAST(SUBSTRING(no_nota, 5) AS UNSIGNED)) FROM penjualan WHERE no_nota REGEXP ?
        ) AS nomor_lama");
        $previous->bind_param('ss', $pattern, $pattern);
        $previous->execute();
        $last = (int) $previous->get_result()->fetch_row()[0];
        $next = $last + 1;
        $update = $db->prepare('UPDATE nota_nomor SET nomor = ? WHERE prefix = ?');
        $update->bind_param('is', $next, $prefix);
        $update->execute();
    } else {
        $increment = $db->prepare('UPDATE nota_nomor SET nomor = nomor + 1 WHERE prefix = ?');
        $increment->bind_param('s', $prefix);
        $increment->execute();
        $result = $db->prepare('SELECT nomor FROM nota_nomor WHERE prefix = ?');
        $result->bind_param('s', $prefix);
        $result->execute();
        $next = $result->get_result()->fetch_row()[0];
    }

    return $prefix . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
}

function positiveQuantity($value): int
{
    $qty = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($qty === false) {
        throw new DomainException('Jumlah barang harus berupa bilangan bulat positif.');
    }
    return $qty;
}

function saleItems(): array
{
    $codes = $_POST['item_kode'] ?? [];
    $quantities = $_POST['item_qty'] ?? [];
    if (!is_array($codes) || !is_array($quantities) || !$codes || array_keys($codes) !== array_keys($quantities)) {
        throw new DomainException('Keranjang tidak valid atau masih kosong.');
    }

    $items = [];
    foreach ($codes as $index => $code) {
        if (!is_string($code) || $code === '' || !lengthAtMost($code, 20)) {
            throw new DomainException('Kode barang tidak valid.');
        }
        $items[$code] = positiveQuantity(($items[$code] ?? 0) + positiveQuantity($quantities[$index]));
    }
    ksort($items, SORT_STRING);
    return $items;
}

function saveSale(mysqli $db, array $user): void
{
    $items = [];
    foreach (saleItems() as $code => $qty) {
        $items[] = ['code' => (string) $code, 'qty' => $qty];
    }
    $description = postText('deskripsi');
    if (!lengthAtMost($description, 255)) {
        throw new DomainException('Catatan nota maksimal 255 karakter.');
    }

    recordSale($db, $user, $items, $description);
}

function recordSale(mysqli $db, array $user, array $items, string $description, ?array $source = null): void
{
    $db->begin_transaction();
    try {
        $receipt = nextReceiptNumber($db, 'POS');
        if ($source !== null) {
            linkScannedReceipt($db, $source, $receipt, 'keluar');
        }
        $date = $source['date'] ?? date('Y-m-d H:i:s');
        $grandTotal = 0;
        $lowStock = false;
        $product = $db->prepare('SELECT kode, nama, harga, stok, min_stok, satuan, satuan_kemasan, isi_kemasan
            FROM barang WHERE kode = ? AND aktif = 1 FOR UPDATE');
        $stock = $db->prepare('UPDATE barang SET stok = stok - ? WHERE kode = ?');
        $line = $db->prepare("INSERT INTO penjualan
            (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal, satuan, harga_jual, satuan_nota, qty_nota)
            VALUES (?, ?, ?, ?, ?, 'keluar', ?, ?, ?, ?, ?)");

        usort($items, static fn (array $a, array $b): int => strcmp($a['code'], $b['code']));
        foreach ($items as $item) {
            $requestedCode = $item['code'];
            $product->bind_param('s', $requestedCode);
            $product->execute();
            $row = $product->get_result()->fetch_assoc();
            if (!$row) {
                throw new DomainException('Barang ' . $requestedCode . ' tidak ditemukan atau sudah nonaktif.');
            }
            $receiptUnit = null;
            $originalQty = null;
            $price = (int) $row['harga'];
            if ($source === null) {
                $qty = $item['qty'];
                $subtotal = transactionAmount($qty, $price, sellingUnit($row['satuan']));
            } else {
                [$qty, $subtotal, $receiptUnit, $originalQty] = receiptLineValues($item, $row);
                $price = $item['price'];
            }
            $remaining = (int) $row['stok'] - $qty;
            if ($source !== null && $remaining < 0) {
                throw new DomainException("Stok {$row['nama']} tidak mencukupi. Periksa jumlah atau catat penerimaan barang lebih dulu.");
            }
            if ($remaining < -2147483648 || $subtotal > PHP_INT_MAX - $grandTotal) {
                throw new DomainException('Jumlah atau nilai barang melampaui batas penyimpanan.');
            }

            $grandTotal += $subtotal;
            $lowStock = $lowStock || $remaining <= (int) $row['min_stok'];
            $stock->bind_param('is', $qty, $row['kode']);
            $stock->execute();
            $line->bind_param('sssiississ', $receipt, $row['kode'], $row['nama'], $qty, $subtotal, $date, $row['satuan'], $price, $receiptUnit, $originalQty);
            $line->execute();
        }
        checkReceiptTotal($source, $grandTotal);

        $itemCount = count($items);
        $buyer = $source['buyer'] ?? null;
        $payment = $source['payment'] ?? null;
        $header = $db->prepare('INSERT INTO nota (no_nota, tanggal, deskripsi, total_nota, jml_item, dibuat_oleh, nama_pembeli, metode_pembayaran)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $header->bind_param('sssiisss', $receipt, $date, $description, $grandTotal, $itemCount, $user['username'], $buyer, $payment);
        $header->execute();
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }

    $message = "Nota $receipt berhasil disimpan — $itemCount item, total Rp " . number_format($grandTotal, 0, ',', '.');
    flash('success', $message . ($lowStock ? '. Periksa barang dengan stok menipis atau habis.' : '.'));
}

function inboundItems(): array
{
    $rows = $_POST['barang_masuk'] ?? [[
        'kode' => postText('kode_barang'),
        'qty' => $_POST['qty'] ?? '',
        'harga' => $_POST['harga_beli'] ?? '',
        'satuan' => '',
    ]];
    if (!is_array($rows) || !$rows || count($rows) > 100) {
        throw new DomainException('Satu nota harus berisi 1 sampai 100 baris barang.');
    }
    $items = [];
    foreach ($rows as $row) {
        $code = $row['kode'] ?? null;
        $qty = $row['qty'] ?? null;
        $unit = $row['satuan'] ?? null;
        $price = filter_var($row['harga'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 2147483647],
        ]);
        if (!is_string($code) || $code === '' || !lengthAtMost($code, 20)
            || !is_string($unit) || !is_string($qty) || $price === false) {
            throw new DomainException('Lengkapi barang, jumlah, satuan, dan harga beli di setiap baris.');
        }
        $items[] = ['code' => $code, 'qty' => trim($qty), 'unit' => $unit, 'price' => $price];
    }
    return $items;
}

function saveInbound(mysqli $db): void
{
    $items = inboundItems();
    $vendor = postText('vendor');
    $token = postText('simpan_token');
    if ($vendor === '' || !lengthAtMost($vendor, 150)) {
        throw new DomainException('Lengkapi nama vendor terlebih dahulu.');
    }
    if ((array_key_exists('barang_masuk', $_POST) || $token !== '') && !preg_match('/\A[a-f0-9]{32}\z/', $token)) {
        throw new DomainException('Muat ulang halaman sebelum menyimpan nota masuk.');
    }
    recordInbound($db, $items, $vendor, $token);
}

function receiptLineValues(array $item, array $product): array
{
    $baseUnit = $product['satuan'];
    $unit = $item['unit'] === '' ? $baseUnit : receiptCatalogUnit($item['unit'], $baseUnit);
    $options = receiptUnitOptions($product);
    if (!isset($options[$unit])) {
        $allowed = implode(', ', $options);
        throw new DomainException("Pilih satuan untuk {$product['nama']} ({$product['kode']}): $allowed.");
    }
    $price = $item['price'];
    if ($unit === 'm' && $baseUnit === 'cm') {
        $qty = meterQuantityInCm($item['qty']);
        $calculated = transactionAmount($qty, $price, $unit);
        $originalQty = number_format($qty / 100, 2, '.', '');
    } else {
        $count = positiveQuantity($item['qty']);
        $qty = $unit === $baseUnit ? $count : $count * (int) $product['isi_kemasan'];
        $calculated = $count * $price;
        $originalQty = (string) $count;
    }
    if ($qty > 2147483647) {
        throw new DomainException("Jumlah {$product['kode']} melebihi batas penyimpanan.");
    }
    return [$qty, $item['subtotal'] ?? $calculated, $unit, $originalQty];
}

function addReceiptAmount(int $sum, int $amount): int
{
    if ($amount > PHP_INT_MAX - $sum) {
        throw new DomainException('Total nota melampaui batas penyimpanan.');
    }
    return $sum + $amount;
}

function checkReceiptTotal(?array $source, int $total): void
{
    if (($source['total'] ?? null) !== null && $source['total'] !== $total) {
        throw new DomainException('Total baris tidak sama dengan total nota. Cocokkan jumlah, harga, dan nilai akhir tiap baris.');
    }
}

function recordInbound(mysqli $db, array $items, string $vendor, string $token = '', ?array $source = null): void
{
    $db->begin_transaction();
    try {
        $receipt = nextReceiptNumber($db, 'STK');
        if ($source !== null) {
            linkScannedReceipt($db, $source, $receipt, 'masuk', $vendor);
        }
        if ($token !== '') {
            $claim = $db->prepare('INSERT IGNORE INTO penerimaan_submit (token, no_nota) VALUES (?, ?)');
            $claim->bind_param('ss', $token, $receipt);
            $claim->execute();
            if ($claim->affected_rows === 0) {
                $db->rollback();
                flash('success', 'Nota masuk ini sudah tersimpan.');
                return;
            }
        }
        foreach ($items as $item) {
            if (isset($item['new_product'])) {
                createCatalogProduct($db, $item['new_product']);
            }
        }
        $date = $source['date'] ?? date('Y-m-d H:i:s');
        $find = $db->prepare('SELECT kode, nama, stok, satuan, satuan_kemasan, isi_kemasan FROM barang WHERE kode = ? AND aktif = 1 FOR UPDATE');
        $codes = array_unique(array_column($items, 'code'));
        sort($codes, SORT_STRING);
        $products = [];
        $stockBySku = [];
        foreach ($codes as $code) {
            $find->bind_param('s', $code);
            $find->execute();
            $product = $find->get_result()->fetch_assoc();
            if (!$product) {
                throw new DomainException("Barang $code tidak ditemukan atau sudah nonaktif.");
            }
            $products[$code] = $product;
            $stockBySku[$product['kode']] = (int) $product['stok'];
        }

        $stock = $db->prepare('UPDATE barang SET stok = stok + ? WHERE kode = ?');
        $line = $db->prepare("INSERT INTO penjualan
            (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal, vendor, harga_beli, satuan, satuan_nota, qty_nota)
            VALUES (?, ?, ?, ?, ?, 'masuk', ?, ?, ?, ?, ?, ?)");
        $grandTotal = 0;
        foreach ($items as $item) {
            $product = $products[$item['code']];
            $code = $product['kode'];
            $baseUnit = $product['satuan'];
            $price = $item['price'];
            [$qty, $amount, $unit, $originalQty] = receiptLineValues($item, $product);
            $grandTotal = addReceiptAmount($grandTotal, $amount);
            $stockBySku[$code] += $qty;
            if ($qty > 2147483647 || $stockBySku[$code] > 2147483647) {
                throw new DomainException("Jumlah stok $code melebihi batas.");
            }

            $stock->bind_param('is', $qty, $code);
            $stock->execute();
            $line->bind_param('sssiississs', $receipt, $code, $product['nama'], $qty, $amount, $date, $vendor, $price, $baseUnit, $unit, $originalQty);
            $line->execute();
        }
        checkReceiptTotal($source, $grandTotal);
        if ($source !== null) {
            rememberVendorAliases($db, $vendor, $items);
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }

    $itemCount = count($items);
    flash('success', "Nota $receipt dari $vendor berhasil disimpan ($itemCount baris barang).");
}
