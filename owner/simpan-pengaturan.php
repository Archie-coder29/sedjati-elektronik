<?php

function saveStoreSettings(mysqli $db): void
{
    $settings = [
        'nama_toko' => postText('nama_toko'),
        'alamat_toko' => postText('alamat_toko'),
        'jam_buka' => postText('jam_buka'),
        'jam_tutup' => postText('jam_tutup'),
    ];
    if ($settings['nama_toko'] === '' || !lengthAtMost($settings['nama_toko'], 255)
        || !lengthAtMost($settings['alamat_toko'], 255)
        || !validTime($settings['jam_buka']) || !validTime($settings['jam_tutup'])) {
        throw new DomainException('Nama toko, alamat, atau jam operasional tidak valid.');
    }

    $db->begin_transaction();
    try {
        $stmt = $db->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
        foreach ($settings as $field => $value) {
            $stmt->bind_param('ss', $field, $value);
            $stmt->execute();
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
    flash('success', 'Pengaturan toko berhasil disimpan!');
}
