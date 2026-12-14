<?php

function addProduct(mysqli $db): void
{
    $name = createCatalogProduct($db, $_POST);
    flash('success', "Barang \"$name\" berhasil ditambahkan ke katalog!");
}

function createCatalogProduct(mysqli $db, array $data): string
{
    $text = static fn (string $field): string => is_string($data[$field] ?? null) ? trim($data[$field]) : '';
    $code = $text('kode');
    $name = $text('nama');
    $category = $text('kategori');
    $unit = isset($data['satuan']) ? $text('satuan') : 'unit';
    $package = $text('satuan_kemasan');
    $packageSizeInput = $text('isi_kemasan');
    $integer = ['options' => ['min_range' => 0, 'max_range' => 2147483647]];
    $price = filter_var($data['harga'] ?? '', FILTER_VALIDATE_INT, $integer);
    $stock = filter_var($data['stok'] ?? '', FILTER_VALIDATE_INT, $integer);
    $minimum = filter_var($data['min_stok'] ?? '', FILTER_VALIDATE_INT, $integer);

    if ($code === '' || !lengthAtMost($code, 20) || $name === '' || !lengthAtMost($name, 150)
        || $category === '' || !lengthAtMost($category, 60) || $price === false || $stock === false
        || $minimum === false || $minimum < 1 || !in_array($unit, inventoryUnits(), true)) {
        throw new DomainException('Lengkapi data barang dengan kode, nama, kategori, jumlah, dan harga yang valid.');
    }
    $packageSize = null;
    if ($package !== '' || $packageSizeInput !== '') {
        $packageSize = filter_var($packageSizeInput, FILTER_VALIDATE_INT, $integer);
        if (!in_array($package, packageUnits(), true) || $unit === $package || !$packageSize) {
            throw new DomainException('Pilih kemasan yang berbeda dari satuan stok dan isi jumlahnya.');
        }
    }
    $package = $package === '' ? null : $package;

    try {
        $stmt = $db->prepare('INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok, satuan, satuan_kemasan, isi_kemasan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssiiissi', $code, $name, $category, $price, $stock, $minimum, $unit, $package, $packageSize);
        $stmt->execute();
    } catch (mysqli_sql_exception $error) {
        if ((int) $error->getCode() === 1062) {
            throw new DomainException("Kode $code sudah ada.");
        }
        throw $error;
    }
    return $name;
}

function updateReorderSettings(mysqli $db): void
{
    $code = postText('kode');
    $days = postText('hari_tunggu');
    $lead = $days === '' ? null : filter_var($days, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 365]]);
    $minimum = filter_var(postText('min_stok'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($code === '' || !lengthAtMost($code, 20) || $lead === false || $minimum === false) {
        throw new DomainException('Isi batas stok minimum dan waktu tunggu vendor antara 0 dan 365 hari.');
    }
    $stmt = $db->prepare('UPDATE barang SET min_stok = ?, hari_tunggu = ? WHERE kode = ?');
    $stmt->bind_param('iis', $minimum, $lead, $code);
    $stmt->execute();
    flash('success', "Pengaturan kulakan untuk $code disimpan.");
}

function changeProductStatus(mysqli $db): void
{
    $code = postText('kode');
    $status = postText('aktif');
    if ($code === '' || !lengthAtMost($code, 20) || !in_array($status, ['0', '1'], true)) {
        throw new DomainException('Kode atau status barang tidak valid.');
    }

    $stmt = $db->prepare('UPDATE barang SET aktif = ? WHERE kode = ? AND aktif <> ?');
    $stmt->bind_param('isi', $status, $code, $status);
    $stmt->execute();
    if ($stmt->affected_rows === 0) {
        throw new DomainException('Barang tidak ditemukan atau statusnya sudah sama.');
    }
    flash('success', $status === '1' ? 'Barang berhasil diaktifkan kembali!' : 'Barang dinonaktifkan. Riwayat tetap tersimpan.');
}
