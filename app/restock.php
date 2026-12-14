<?php

function inventoryDemand(mysqli $db): array
{
    $result = $db->query("SELECT b.kode, b.nama, b.kategori, b.stok, b.min_stok, b.harga, b.satuan,
            b.satuan_kemasan, b.isi_kemasan, b.hari_tunggu, COALESCE(SUM(p.qty), 0) AS total_terjual
        FROM barang b
        LEFT JOIN penjualan p ON p.kode_barang = b.kode AND p.tipe_transaksi = 'keluar'
            AND p.tanggal >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
            AND p.tanggal < CURDATE() + INTERVAL 1 DAY
        WHERE b.aktif = 1
        GROUP BY b.kode, b.nama, b.kategori, b.stok, b.min_stok, b.harga, b.satuan,
            b.satuan_kemasan, b.isi_kemasan, b.hari_tunggu");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function reorderSuggestion(array $product): array
{
    $dailySales = max(0, (int) $product['total_terjual']) / 30;
    $lead = (int) ($product['hari_tunggu'] ?? 0);
    $minimum = (int) $product['min_stok'];
    $threshold = $minimum + (int) ceil($dailySales * $lead);
    $target = $threshold + max(1, $minimum, (int) ceil($dailySales * 7));
    $shortage = max(0, $target - (int) $product['stok']);
    $package = (int) ($product['isi_kemasan'] ?? 0);
    $suggestion = $package > 0
        ? (int) ceil($shortage / $package) . ' ' . $product['satuan_kemasan']
        : displayStock($shortage, $product['satuan']);
    return ['threshold' => $threshold, 'suggestion' => $suggestion, 'lead' => $lead];
}

function restockList(array $products): array
{
    $needed = [];
    foreach ($products as $product) {
        $plan = reorderSuggestion($product);
        if ($product['stok'] <= $plan['threshold']) {
            $needed[] = $product + $plan;
        }
    }
    usort($needed, static function (array $a, array $b): int {
        return ($a['stok'] / max(1, $a['threshold'])) <=> ($b['stok'] / max(1, $b['threshold']))
            ?: strcmp($a['kode'], $b['kode']);
    });
    return $needed;
}
