<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<div class="card" style="max-width:560px;">
    <div class="card-header">
        <div>
            <div class="card-title">Pengaturan Toko</div>
            <div class="card-sub">Ubah nama, alamat, dan jam operasional toko</div>
        </div>
    </div>
    <form method="POST">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="simpan_setting">
        <div class="form-group">
            <label class="form-label">Nama Toko</label>
            <input type="text" name="nama_toko" class="form-input"
                   value="<?= htmlspecialchars($nama_toko) ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Alamat Toko</label>
            <input type="text" name="alamat_toko" class="form-input"
                   value="<?= htmlspecialchars($alamat_toko) ?>">
        </div>
        <hr class="divider">
        <div style="font-size:13px; font-weight:700; color:var(--slate-700); margin-bottom:12px;">
            Jam Operasional (menentukan status OPEN / CLOSED di header)
        </div>
        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label">Jam Buka</label>
                <input type="time" name="jam_buka" class="form-input"
                       value="<?= htmlspecialchars($jam_buka) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Jam Tutup</label>
                <input type="time" name="jam_tutup" class="form-input"
                       value="<?= htmlspecialchars($jam_tutup) ?>" required>
            </div>
        </div>
        <div style="background:var(--amber-50); border:1px solid var(--amber-500); border-radius:8px; padding:10px 14px; font-size:12px; color:var(--amber-600); margin-bottom:16px;">
            Status sekarang:
            <strong><?= $toko_buka ? '● OPEN' : '● CLOSED' ?></strong>
            (<?= date('H:i') ?> WIB — jam buka <?= $jam_buka ?> s/d <?= $jam_tutup ?>)
        </div>
        <button type="submit" class="btn btn-amber">
            <span class="material-symbols-outlined">save</span> Simpan Pengaturan
        </button>
    </form>
</div>

<?php $scanIssue = receiptScanIssue(); ?>
<div class="card" style="max-width:560px;">
    <div class="card-header">
        <div>
            <div class="card-title">Pembacaan Nota</div>
            <div class="card-sub"><?= e($scanIssue ?? 'Kunci pembacaan nota tersimpan.') ?></div>
        </div>
    </div>
    <?php if (trim((string) getenv('GEMINI_API_KEY')) !== ''): ?>
        <p>Kunci dikelola dari konfigurasi server.</p>
    <?php else: ?>
        <form method="POST">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="simpan_pembaca_nota">
            <div class="form-group">
                <label class="form-label" for="gemini-key">API Key Gemini</label>
                <input type="password" name="gemini_key" id="gemini-key" class="form-input"
                       maxlength="256" autocomplete="off" autocapitalize="off" spellcheck="false" required>
            </div>
            <button type="submit" class="btn btn-slate">Periksa dan Simpan Kunci</button>
        </form>
    <?php endif; ?>
</div>
