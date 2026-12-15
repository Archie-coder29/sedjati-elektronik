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

function saveReceiptReaderSettings(): void
{
    if (trim((string) getenv('GEMINI_API_KEY')) !== '') {
        throw new DomainException('Kunci pembacaan nota dikelola dari konfigurasi server.');
    }
    if (!function_exists('curl_init') || !class_exists('finfo')) {
        throw new DomainException('Pembacaan nota membutuhkan cURL dan Fileinfo pada PHP di hosting.');
    }
    $key = postText('gemini_key');
    if (!preg_match('~\A[A-Za-z0-9_.=+/-]{16,256}\z~', $key)) {
        throw new DomainException('Masukkan API key lengkap dari Google AI Studio.');
    }

    $model = json_decode(geminiRequest($key), true);
    $methods = $model['supportedGenerationMethods'] ?? null;
    if (!is_array($methods) || !in_array('generateContent', $methods, true)) {
        throw new DomainException('Model pembacaan nota belum tersedia untuk konfigurasi akun ini.');
    }
    installGeminiKey($key);
    flash('success', 'Kunci pembacaan nota tersimpan. Foto atau unggah nota dari menu scan untuk mengisi rincian otomatis.');
}
