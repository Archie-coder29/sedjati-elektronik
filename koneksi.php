<?php

if (!defined('SEDJATI_DATABASE')) {
    http_response_code(404);
    exit;
}

$localConfig = __DIR__ . '/koneksi.local.php';
$config = is_file($localConfig) ? require $localConfig : [];

$host = getenv('SEDJATI_DB_HOST') ?: ($config['host'] ?? '127.0.0.1');
$port = (int) (getenv('SEDJATI_DB_PORT') ?: ($config['port'] ?? 3306));
$user = getenv('SEDJATI_DB_USER') ?: ($config['user'] ?? 'root');
$password = getenv('SEDJATI_DB_PASSWORD');
if ($password === false) {
    $password = $config['password'] ?? '';
}
$database = getenv('SEDJATI_DB_NAME') ?: ($config['database'] ?? 'db_sedjati_elektronik');

$koneksi = new mysqli($host, $user, $password, $database, $port);
