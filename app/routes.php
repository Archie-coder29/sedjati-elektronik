<?php

if (!defined('SEDJATI_ENTRY')) {
    http_response_code(404);
    exit;
}

function rolePages(): array
{
    return [
        'admin' => [
            'dashboard' => ['admin/kasir.php', 'Catat Penjualan', 'point_of_sale'],
            'inbound' => ['admin/inbound.php', 'Catat Barang Masuk', 'move_to_inbox'],
            'stok' => ['admin/stok.php', 'Stok & Katalog Barang', 'inventory_2'],
            'scan_masuk' => ['admin/scan-nota.php', 'Scan Nota Vendor', 'document_scanner'],
            'scan_jual' => ['admin/scan-nota.php', 'Scan Nota Penjualan', 'receipt_long'],
        ],
        'owner' => [
            'dashboard' => ['owner/dashboard.php', 'Pantau Toko', 'dashboard'],
            'laporan' => ['owner/laporan.php', 'Laporan Keuangan', 'account_balance_wallet'],
            'history' => ['owner/history.php', 'Riwayat Transaksi', 'receipt_long'],
            'kulakan' => ['owner/kulakan.php', 'Kebutuhan Kulakan', 'inventory'],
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
        redirectTo(attemptLogin($db) ? 'dashboard' : 'login');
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
        'ubah_kulakan' => ['admin', 'stok', 'admin/katalog.php', 'updateReorderSettings'],
        'baca_nota_masuk' => ['admin', 'scan_masuk', 'admin/tindakan-scan.php', 'readInboundReceipt'],
        'baca_nota_jual' => ['admin', 'scan_jual', 'admin/tindakan-scan.php', 'readSaleReceipt'],
        'salin_nota_masuk' => ['admin', 'scan_masuk', 'admin/tindakan-scan.php', 'startInboundPaperReceipt'],
        'salin_nota_jual' => ['admin', 'scan_jual', 'admin/tindakan-scan.php', 'startSalePaperReceipt'],
        'simpan_scan_masuk' => ['admin', 'scan_masuk', 'admin/tindakan-scan.php', 'saveInboundScan'],
        'simpan_scan_jual' => ['admin', 'scan_jual', 'admin/tindakan-scan.php', 'saveSaleScan'],
        'simpan_setting' => ['owner', 'pengaturan', 'owner/simpan-pengaturan.php', 'saveStoreSettings'],
        'simpan_pembaca_nota' => ['owner', 'pengaturan', 'owner/simpan-pengaturan.php', 'saveReceiptReaderSettings'],
    ];
    if (!isset($actions[$action])) {
        abortRequest(400, 'Aksi tidak dikenali.');
    }

    [$role, $view, $file, $handler] = $actions[$action];
    if ($user['role'] !== $role) {
        abortRequest(403, 'Role ini tidak memiliki akses ke aksi tersebut.');
    }

    checkCsrf();
    $scan = $action === 'baca_nota_masuk' || $action === 'baca_nota_jual';
    $scanJson = $scan && ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    require __DIR__ . '/../' . $file;
    try {
        $handler($db, $user);
    } catch (DomainException $error) {
        if ($scanJson) {
            sendJsonResponse(['message' => $error->getMessage()], 422);
        }
        flash('error', $error->getMessage());
        redirectTo($view);
    }
    if ($scanJson) {
        sendJsonResponse(['ok' => true]);
    }
    redirectTo($view, fragment: $scan ? 'rincian-nota' : '');
}
