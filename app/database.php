<?php

require_once __DIR__ . '/../database/schema.php';

function openDatabase(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connectionFile = __DIR__ . '/../koneksi.php';
    if (!is_file($connectionFile) || !is_readable($connectionFile)) {
        throw new RuntimeException('File koneksi database tidak dapat dibaca.', 9001);
    }
    require $connectionFile;
    if (!(($koneksi ?? null) instanceof mysqli)) {
        throw new RuntimeException('File koneksi tidak membuka koneksi database.', 9002);
    }
    $koneksi->set_charset('utf8mb4');
    $koneksi->query("SET time_zone = '+07:00'");
    return $koneksi;
}
