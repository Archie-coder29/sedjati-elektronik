<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= htmlspecialchars($nama_toko) ?> — Sistem POS</title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet"/>
    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    <!-- Chart.js -->
    <link rel="stylesheet" href="assets/css/app.css?v=<?= (int) filemtime(__DIR__ . '/../assets/css/app.css') ?>">
    <?php if ($user && $user['role'] === 'owner' && in_array($view, ['dashboard', 'laporan'], true)): ?>
        <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php endif; ?>
</head>
<body<?= ($user['role'] ?? '') === 'admin' ? ' class="admin-shell"' : '' ?>>
