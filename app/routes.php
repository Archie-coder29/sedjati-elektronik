<?php

function rolePages(): array
{
    return [
        'admin' => [
            'dashboard' => ['admin/kasir.php', 'Catat Penjualan', 'point_of_sale'],
            'inbound' => ['admin/inbound.php', 'Catat Barang Masuk', 'move_to_inbox'],
            'stok' => ['admin/stok.php', 'Stok & Katalog Barang', 'inventory_2'],
        ],
        'owner' => [
            'dashboard' => ['owner/dashboard.php', 'Pantau Toko', 'dashboard'],
            'laporan' => ['owner/laporan.php', 'Laporan Keuangan', 'account_balance_wallet'],
            'history' => ['owner/history.php', 'Riwayat Transaksi', 'receipt_long'],
            'cetak' => ['owner/cetak.php', 'Pusat Cetak Laporan', 'print'],
            'pengaturan' => ['owner/pengaturan.php', 'Pengaturan Toko', 'settings'],
        ],
    ];
}

function dispatchPost(mysqli $db, ?array $user): void
{
    $action = postText('action');
    if ($action === 'login') {
        checkCsrf();
        if (!$user) {
            attemptLogin($db);
        }
        redirectTo();
    }
    if (!$user) {
        abortRequest(401, 'Silakan masuk terlebih dahulu.');
    }
    if ($action === 'logout') {
        checkCsrf();
        endAuthSession();
        redirectTo();
    }

    $actions = [
        'simpan_penjualan' => ['admin', 'dashboard', 'admin/penjualan.php', 'saveSale'],
        'simpan_masuk' => ['admin', 'inbound', 'admin/penjualan.php', 'saveInbound'],
        'tambah_barang' => ['admin', 'stok', 'admin/katalog.php', 'addProduct'],
        'ubah_status_barang' => ['admin', 'stok', 'admin/katalog.php', 'changeProductStatus'],
        'simpan_setting' => ['owner', 'pengaturan', 'owner/simpan-pengaturan.php', 'saveStoreSettings'],
    ];
    if (!isset($actions[$action])) {
        abortRequest(400, 'Aksi tidak dikenali.');
    }

    [$role, $view, $file, $handler] = $actions[$action];
    if ($user['role'] !== $role) {
        abortRequest(403, 'Role ini tidak memiliki akses ke aksi tersebut.');
    }

    checkCsrf();
    require __DIR__ . '/../' . $file;
    try {
        $handler($db, $user);
    } catch (DomainException $error) {
        flash('error', $error->getMessage());
    }
    redirectTo($view);
}
