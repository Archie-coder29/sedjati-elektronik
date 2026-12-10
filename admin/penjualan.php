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
    $items = saleItems();
    $description = postText('deskripsi');
    if (!lengthAtMost($description, 255)) {
        throw new DomainException('Catatan nota maksimal 255 karakter.');
    }

    $db->begin_transaction();
    try {
        $receipt = nextReceiptNumber($db, 'POS');
        $date = date('Y-m-d H:i:s');
        $grandTotal = 0;
        $lowStock = false;
        $product = $db->prepare('SELECT kode, nama, harga, stok, min_stok FROM barang WHERE kode = ? AND aktif = 1 FOR UPDATE');
        $stock = $db->prepare('UPDATE barang SET stok = stok - ? WHERE kode = ?');
        $line = $db->prepare("INSERT INTO penjualan (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal)
            VALUES (?, ?, ?, ?, ?, 'keluar', ?)");

        foreach ($items as $requestedCode => $qty) {
            $product->bind_param('s', $requestedCode);
            $product->execute();
            $row = $product->get_result()->fetch_assoc();
            if (!$row) {
                throw new DomainException('Barang ' . $requestedCode . ' tidak ditemukan atau sudah nonaktif.');
            }
            $remaining = (int) $row['stok'] - $qty;
            $subtotal = (int) $row['harga'] * $qty;
            if ($remaining < -2147483648 || $subtotal > PHP_INT_MAX - $grandTotal) {
                throw new DomainException('Jumlah atau nilai barang melampaui batas penyimpanan.');
            }

            $grandTotal += $subtotal;
            $lowStock = $lowStock || $remaining <= (int) $row['min_stok'];
            $stock->bind_param('is', $qty, $row['kode']);
            $stock->execute();
            $line->bind_param('sssiis', $receipt, $row['kode'], $row['nama'], $qty, $subtotal, $date);
            $line->execute();
        }

        $itemCount = count($items);
        $header = $db->prepare('INSERT INTO nota (no_nota, tanggal, deskripsi, total_nota, jml_item, dibuat_oleh)
            VALUES (?, ?, ?, ?, ?, ?)');
        $header->bind_param('sssiis', $receipt, $date, $description, $grandTotal, $itemCount, $user['username']);
        $header->execute();
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }

    $message = "Nota $receipt berhasil disimpan — $itemCount item, total Rp " . number_format($grandTotal, 0, ',', '.');
    flash('success', $message . ($lowStock ? '. Periksa barang dengan stok menipis atau habis.' : '.'));
}

function saveInbound(mysqli $db): void
{
    $code = postText('kode_barang');
    $qty = positiveQuantity($_POST['qty'] ?? '');
    $vendor = postText('vendor');
    $price = filter_var($_POST['harga_beli'] ?? '', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 2147483647],
    ]);
    if ($code === '' || !lengthAtMost($code, 20) || $vendor === '' || !lengthAtMost($vendor, 150) || $price === false) {
        throw new DomainException('Lengkapi barang, vendor, dan harga beli dengan benar.');
    }

    $db->begin_transaction();
    try {
        $receipt = nextReceiptNumber($db, 'STK');
        $stmt = $db->prepare('SELECT kode, nama, stok FROM barang WHERE kode = ? AND aktif = 1 FOR UPDATE');
        $stmt->bind_param('s', $code);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        if (!$product || (int) $product['stok'] + $qty > 2147483647) {
            throw new DomainException('Barang tidak aktif, tidak ditemukan, atau jumlah stok melebihi batas.');
        }
        $date = date('Y-m-d H:i:s');
        $total = $qty * $price;
        $stock = $db->prepare('UPDATE barang SET stok = stok + ? WHERE kode = ?');
        $stock->bind_param('is', $qty, $product['kode']);
        $stock->execute();
        $line = $db->prepare("INSERT INTO penjualan
            (no_nota, kode_barang, nama_barang, qty, total, tipe_transaksi, tanggal, vendor, harga_beli)
            VALUES (?, ?, ?, ?, ?, 'masuk', ?, ?, ?)");
        $line->bind_param('sssiissi', $receipt, $product['kode'], $product['nama'], $qty, $total, $date, $vendor, $price);
        $line->execute();
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }

    flash('success', "$receipt — Stok {$product['nama']} bertambah $qty unit dari $vendor!");
}
