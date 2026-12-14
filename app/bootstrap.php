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

set_exception_handler(function (Throwable $error): void {
    error_log((string) $error);
    abortRequest(500, 'Sistem sedang mengalami gangguan. Coba lagi atau hubungi pengelola toko.');
});

startAuthSession();
$koneksi = openDatabase();
ensureSchema($koneksi);
