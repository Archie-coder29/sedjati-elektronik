<?php

function storeSettings(mysqli $db): array
{
    $defaults = [
        'jam_buka' => '08:00',
        'jam_tutup' => '21:00',
        'nama_toko' => 'Toko Sedjati Elektronik',
        'alamat_toko' => '',
    ];
    $result = $db->query('SELECT kunci, nilai FROM pengaturan');
    $settings = [];
    while ($row = $result->fetch_assoc()) {
        $settings[$row['kunci']] = $row['nilai'];
    }
    return array_replace($defaults, array_intersect_key($settings, $defaults));
}

function validTime(string $time): bool
{
    return preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time) === 1;
}

function storeIsOpen(string $open, string $close): bool
{
    $now = date('H:i');
    if ($open > $close) {
        return $now >= $open || $now < $close;
    }
    return $now >= $open && $now < $close;
}
