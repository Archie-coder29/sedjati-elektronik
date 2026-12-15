<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="login-logo-icon">⚡</div>
            <div class="login-title"><?= htmlspecialchars($nama_toko) ?></div>
            <div class="login-sub">Sistem Kasir &amp; Manajemen Inventaris</div>
        </div>
        <form method="POST" action="index.php?view=login">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" class="form-input"
                       placeholder="Masukkan username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input"
                       placeholder="Masukkan password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-amber btn-block btn-lg" style="margin-top:8px;">
                <span class="material-symbols-outlined">login</span> Masuk ke Sistem
            </button>
        </form>
    </div>
</div>
