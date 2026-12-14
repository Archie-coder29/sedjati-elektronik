<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<div class="topbar">
        <div class="topbar-kiri">
            <div class="topbar-judul">
                <?php
                $titles = [
                    'dashboard' => $is_admin ? 'Catat Penjualan' : 'Pantau Toko',
                    'inbound'   => 'Catat Barang Masuk',
                    'scan_masuk' => 'Scan Nota Vendor',
                    'scan_jual' => 'Scan Nota Penjualan',
                    'stok'      => 'Stok & Katalog Barang',
                    'laporan'   => 'Laporan Keuangan',
                    'history'   => 'Riwayat Transaksi',
                    'cetak'     => 'Pusat Cetak Laporan',
                    'pengaturan'=> 'Pengaturan Toko',
                ];
                echo $titles[$view] ?? 'Dashboard';
                ?>
            </div>
            <?php if ($toko_buka): ?>
                <span class="badge-status badge-open">
                    <span class="pulsing-dot dot-green"></span>
                    OPEN <?= $jam_buka ?> – <?= $jam_tutup ?> WIB
                </span>
            <?php else: ?>
                <span class="badge-status badge-closed">
                    <span class="pulsing-dot dot-red"></span>
                    CLOSED — Buka Pkl. <?= $jam_buka ?> WIB
                </span>
            <?php endif; ?>
        </div>
        <div class="topbar-kanan">
            <div class="topbar-jam">
                <div style="display:flex; align-items:baseline; gap:3px;">
                    <span class="jam-angka" id="jamHM"><?= date('H:i') ?></span>
                    <span class="jam-detik" id="jamS">:<?= date('s') ?> WIB</span>
                </div>
                <div class="jam-divider"></div>
                <div class="jam-info">
                    <span class="jam-tanggal" id="jamTgl"><?= date('l, d M Y') ?></span>
                    <span class="jam-hari" id="jamHari"></span>
                </div>
            </div>
        </div>
    </div>
