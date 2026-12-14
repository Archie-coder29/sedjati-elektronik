<?php

define('SEDJATI_ENTRY', true);

require __DIR__ . '/app/bootstrap.php';

$startupStage = 'AKUN';
$user = authenticatedUser($koneksi);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    $startupStage = 'TRANSAKSI';
    dispatchPost($koneksi, $user);
}
if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD, POST');
    abortRequest(405, 'Metode permintaan tidak didukung.');
}
if (isset($_GET['logout']) || isset($_GET['aktifkan']) || isset($_GET['nonaktif'])) {
    header('Allow: POST');
    abortRequest(405, 'Gunakan tombol aksi dari halaman aplikasi.');
}

$routes = rolePages();
$view = queryText('view', 'dashboard');
if ($user) {
    $pages = $routes[$user['role']];
    $view = $view === 'kasir' ? 'dashboard' : $view;
    if (queryText('view') === 'kasir' && $user['role'] !== 'admin') {
        abortRequest(403, 'Halaman ini hanya untuk admin.');
    }
    if (!isset($pages[$view])) {
        if (isset($routes['admin'][$view]) || isset($routes['owner'][$view])) {
            abortRequest(403, 'Role ini tidak memiliki akses ke halaman tersebut.');
        }
        abortRequest(404, 'Halaman tidak ditemukan.');
    }
    [$page, $title] = $pages[$view];
}

$startupStage = 'PENGATURAN';
$settings = storeSettings($koneksi);
$nama_toko = $settings['nama_toko'];
$alamat_toko = $settings['alamat_toko'];
$jam_buka = validTime($settings['jam_buka']) ? $settings['jam_buka'] : '08:00';
$jam_tutup = validTime($settings['jam_tutup']) ? $settings['jam_tutup'] : '21:00';
$toko_buka = storeIsOpen($jam_buka, $jam_tutup);
$toast = $_SESSION['toast'] ?? '';
unset($_SESSION['toast']);

$startupStage = 'TAMPILAN';
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/toast.php';

if (!$user) {
    require __DIR__ . '/partials/login.php';
} else {
    require __DIR__ . '/partials/sidebar.php';
    echo '<div class="main-wrap">';
    require __DIR__ . '/partials/topbar.php';
    echo '<main class="page-content">';
    $startupStage = $view === 'scan_masuk' || $view === 'scan_jual' ? 'SCAN' : 'HALAMAN';
    require __DIR__ . '/' . $page;
    echo '</main></div>';
}
require __DIR__ . '/partials/footer.php';
