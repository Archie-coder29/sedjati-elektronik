<?php

function addProduct(mysqli $db): void
{
    $code = postText('kode');
    $name = postText('nama');
    $category = postText('kategori');
    $integer = ['options' => ['min_range' => 0, 'max_range' => 2147483647]];
    $price = filter_var($_POST['harga'] ?? '', FILTER_VALIDATE_INT, $integer);
    $stock = filter_var($_POST['stok'] ?? '', FILTER_VALIDATE_INT, $integer);
    $minimum = filter_var($_POST['min_stok'] ?? '', FILTER_VALIDATE_INT, $integer);

    if ($code === '' || !lengthAtMost($code, 20) || $name === '' || !lengthAtMost($name, 150)
        || $category === '' || !lengthAtMost($category, 60) || $price === false || $stock === false
        || $minimum === false || $minimum < 1) {
        throw new DomainException('Lengkapi data barang dengan kode, nama, kategori, jumlah, dan harga yang valid.');
    }

    try {
        $stmt = $db->prepare('INSERT INTO barang (kode, nama, kategori, harga, stok, min_stok) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssiii', $code, $name, $category, $price, $stock, $minimum);
        $stmt->execute();
    } catch (mysqli_sql_exception $error) {
        if ((int) $error->getCode() === 1062) {
            throw new DomainException("Kode $code sudah ada.");
        }
        throw $error;
    }
    flash('success', "Barang \"$name\" berhasil ditambahkan ke katalog!");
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
