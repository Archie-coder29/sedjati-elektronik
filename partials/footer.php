<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<script defer src="assets/js/app.js"></script>
<?php if ($showWorkspace): ?>
<script defer src="<?= e(assetUrl('assets/js/store-menu.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
