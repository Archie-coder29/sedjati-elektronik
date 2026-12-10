<?php

function ensureSchema(mysqli $db): void
{
    if (schemaReady($db)) {
        return;
    }

    $lock = hash('sha256', $db->query('SELECT DATABASE()')->fetch_row()[0] . ':sedjati-schema');
    if ((int) $db->query("SELECT GET_LOCK('$lock', 10)")->fetch_row()[0] !== 1) {
        throw new RuntimeException('Tidak dapat mengunci migrasi database.');
    }

    try {
        if (!schemaReady($db)) {
            createTables($db);
            migrateLegacyData($db);
            $db->query('INSERT INTO sedjati_schema (version) VALUES (1)');
        }
    } finally {
        $db->query("SELECT RELEASE_LOCK('$lock')");
    }
}

function schemaReady(mysqli $db): bool
{
    try {
        return $db->query('SELECT version FROM sedjati_schema WHERE version = 1')->num_rows > 0;
    } catch (mysqli_sql_exception $error) {
        if ((int) $error->getCode() === 1146) {
            return false;
        }
        throw $error;
    }
}

function createTables(mysqli $db): void
{
    $db->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) DEFAULT NULL,
        role VARCHAR(20) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS barang (
        kode VARCHAR(20) PRIMARY KEY,
        nama VARCHAR(150) NOT NULL,
        kategori VARCHAR(60) NOT NULL,
        harga INT NOT NULL DEFAULT 0,
        stok INT NOT NULL DEFAULT 0,
        min_stok INT NOT NULL DEFAULT 5,
        aktif TINYINT NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS penjualan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        no_nota VARCHAR(20) NOT NULL DEFAULT '',
        kode_barang VARCHAR(20) NOT NULL,
        nama_barang VARCHAR(150) DEFAULT '',
        qty INT NOT NULL DEFAULT 0,
        total BIGINT DEFAULT 0,
        tipe_transaksi VARCHAR(20) NOT NULL DEFAULT 'keluar',
        tanggal DATETIME NOT NULL,
        vendor VARCHAR(150) DEFAULT '-',
        harga_beli INT DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS nota (
        id INT AUTO_INCREMENT PRIMARY KEY,
        no_nota VARCHAR(20) NOT NULL UNIQUE,
        tanggal DATETIME NOT NULL,
        deskripsi VARCHAR(255) DEFAULT '',
        total_nota BIGINT NOT NULL DEFAULT 0,
        jml_item INT NOT NULL DEFAULT 0,
        dibuat_oleh VARCHAR(50) DEFAULT 'karyawan'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS pengaturan (
        kunci VARCHAR(60) PRIMARY KEY,
        nilai VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS nota_nomor (
        prefix VARCHAR(3) PRIMARY KEY,
        nomor BIGINT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS login_attempts (
        client_key CHAR(64) PRIMARY KEY,
        window_start INT UNSIGNED NOT NULL,
        attempts INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS sedjati_schema (
        version INT PRIMARY KEY
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function migrateLegacyData(mysqli $db): void
{
    if ($db->query("SHOW COLUMNS FROM barang LIKE 'aktif'")->num_rows === 0) {
        $db->query('ALTER TABLE barang ADD COLUMN aktif TINYINT NOT NULL DEFAULT 1');
    }
    if ($db->query("SHOW COLUMNS FROM penjualan LIKE 'no_nota'")->num_rows === 0) {
        $db->query("ALTER TABLE penjualan ADD COLUMN no_nota VARCHAR(20) DEFAULT '' AFTER id");
    }
    if ($db->query("SHOW COLUMNS FROM penjualan LIKE 'nama_barang'")->num_rows === 0) {
        $db->query("ALTER TABLE penjualan ADD COLUMN nama_barang VARCHAR(150) DEFAULT '' AFTER kode_barang");
    }
    $db->query('ALTER TABLE users MODIFY password VARCHAR(255) DEFAULT NULL');
    $db->query("ALTER TABLE penjualan MODIFY total BIGINT DEFAULT 0,
        MODIFY nama_barang VARCHAR(150) DEFAULT '', MODIFY vendor VARCHAR(150) DEFAULT '-'");

    $db->begin_transaction();
    try {
        $db->query("UPDATE penjualan p JOIN barang b ON p.kode_barang = b.kode
            SET p.nama_barang = b.nama WHERE p.nama_barang IS NULL OR p.nama_barang = ''");
        $db->query("UPDATE penjualan SET no_nota = CONCAT('LEG-', id) WHERE no_nota IS NULL OR no_nota = ''");
        backfillReceipts($db);
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}

function backfillReceipts(mysqli $db): void
{
    $db->query("INSERT INTO nota (no_nota, tanggal, deskripsi, total_nota, jml_item, dibuat_oleh)
        SELECT p.no_nota, MIN(p.tanggal), '', COALESCE(SUM(p.total), 0), COUNT(*), NULL
        FROM penjualan p LEFT JOIN nota n ON n.no_nota = p.no_nota
        WHERE p.tipe_transaksi = 'keluar' AND p.tanggal IS NOT NULL AND n.id IS NULL
        GROUP BY p.no_nota");
}
