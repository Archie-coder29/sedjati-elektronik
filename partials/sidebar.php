<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<aside class="sidebar" id="store-sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-inner">
            <div class="sidebar-logo-icon">⚡</div>
            <div>
                <div class="sidebar-nama"><?= e($nama_toko) ?></div>
                <div class="sidebar-sub"><?= $user['role'] === 'admin' ? 'Terminal Kasir' : 'Panel Pemilik' ?></div>
            </div>
        </div>
        <button type="button" class="store-menu-close" id="store-menu-close" aria-label="Tutup menu" hidden>×</button>
    </div>
    <nav class="sidebar-nav" aria-label="Menu utama">
        <div class="sidebar-label"><?= $user['role'] === 'admin' ? 'Menu Kasir' : 'Menu Pemilik' ?></div>
        <?php foreach ($pages as $key => [, $label, $icon]): ?>
            <a href="?view=<?= e($key) ?>" class="sidebar-item<?= $key === $view ? ' aktif' : '' ?>"<?= $key === $view ? ' aria-current="page"' : '' ?>>
                <span class="material-symbols-outlined nav-ikon"><?= e($icon) ?></span> <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <strong><?= e($user['username']) ?></strong>
            <?= $user['role'] === 'admin' ? 'Admin / Kasir' : 'Pemilik' ?>
        </div>
        <form method="POST" action="index.php" data-confirm="Yakin keluar dari sistem?">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="btn btn-ghost btn-block" style="color:var(--red-300); border-color:var(--slate-700);">
                <span class="material-symbols-outlined">logout</span> Keluar
            </button>
        </form>
    </div>
</aside>
<button type="button" class="store-menu-backdrop" id="store-menu-backdrop" aria-hidden="true" tabindex="-1" hidden></button>
