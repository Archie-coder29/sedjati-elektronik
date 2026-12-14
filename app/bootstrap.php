<?php

if (!defined('SEDJATI_ENTRY')) {
    http_response_code(404);
    exit;
}

define('SEDJATI_DATABASE', true);

ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/routes.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/units.php';
require_once __DIR__ . '/receipt-scan.php';
require_once __DIR__ . '/restock.php';

$startupStage = 'SESI';
set_exception_handler(function (Throwable $error) use (&$startupStage): void {
    $detail = match (true) {
        $error instanceof mysqli_sql_exception => (string) $error->getCode(),
        $error instanceof ParseError => 'SINTAKS',
        in_array($error->getCode(), [9001, 9002], true) => (string) $error->getCode(),
        default => 'PHP',
    };
    $reference = 'SJT-' . $startupStage . '-' . $detail;
    error_log($reference . ' ' . get_class($error) . ' ' . basename($error->getFile()) . ':' . $error->getLine());
    abortRequest(500, 'Sistem sedang mengalami gangguan. Kode pemeriksaan ' . $reference . '.');
});

startAuthSession();
$startupStage = 'DATABASE';
$koneksi = openDatabase();
$startupStage = 'SKEMA';
ensureSchema($koneksi);
$startupStage = 'HALAMAN';
