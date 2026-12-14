<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<table class="tbl print-tbl">
    <thead>
        <tr><th>SKU</th><th>Barang</th><th>Stok</th><th>Batas Pesan</th><th>Saran Kulak</th></tr>
    </thead>
    <tbody>
        <?php if (!$daftar_kulakan): ?>
            <tr><td colspan="5">Belum ada barang yang perlu dikulak.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar_kulakan as $item): ?>
            <tr>
                <td><?= e($item['kode']) ?></td>
                <td><?= e($item['nama']) ?></td>
                <td><?= e(displayStock($item['stok'], $item['satuan'])) ?></td>
                <td><?= e(displayStock($item['threshold'], $item['satuan'])) ?></td>
                <td><?= e($item['suggestion']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
