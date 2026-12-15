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
$view = queryText('view', 'login') ?: 'login';
$showWorkspace = $user !== null && $view !== 'login';
$page = null;
$pageNotice = '';
if ($showWorkspace) {
    $pages = $routes[$user['role']];
    if ($view === 'kasir' && $user['role'] === 'admin') {
        $view = 'dashboard';
    }
    if (isset($pages[$view])) {
        [$page, $title] = $pages[$view];
    } else {
        $restricted = $view === 'kasir' || isset($routes['admin'][$view]) || isset($routes['owner'][$view]);
        http_response_code($restricted ? 403 : 404);
        $title = 'Menu Tidak Tersedia';
        $pageNotice = $restricted ? 'Akun ini tidak memiliki akses ke menu tersebut.' : 'Halaman tidak ditemukan.';
    }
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

if (!$showWorkspace) {
    require __DIR__ . '/partials/login.php';
} else {
    require __DIR__ . '/partials/sidebar.php';
    echo '<div class="main-wrap" id="store-main">';
    require __DIR__ . '/partials/topbar.php';
    echo '<main class="page-content">';
    $startupStage = $view === 'scan_masuk' || $view === 'scan_jual' ? 'SCAN' : 'HALAMAN';
    if ($page !== null) {
        require __DIR__ . '/' . $page;
    } else {
        ?>
        <section class="card">
            <h1 class="card-title"><?= e($title) ?></h1>
            <p class="form-group"><?= e($pageNotice) ?></p>
            <a href="?view=dashboard" class="btn btn-slate">Kembali ke Halaman Utama</a>
        </section>
        <?php
    }
    echo '</main></div>';
}
require __DIR__ . '/partials/footer.php';
