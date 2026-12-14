<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php $daftar_kulakan = restockList(inventoryDemand($koneksi)); ?>
<section class="card print-section">
    <div class="card-header">
        <div>
            <div class="card-title">Daftar Kebutuhan Kulakan</div>
            <div class="card-sub"><?= e($nama_toko) ?> · <?= date('d/m/Y') ?></div>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-amber no-print">Cetak Daftar</button>
    </div>
    <p class="card-sub form-group no-print">Batas pesan mencakup stok minimum dan perkiraan pemakaian selama menunggu vendor jika waktunya diisi di katalog.</p>
    <div class="tbl-wrap"><?php require __DIR__ . '/tabel-kulakan.php'; ?></div>
</section>
