<?php if (!defined('SEDJATI_ENTRY')) { http_response_code(404); exit; } ?>
<?php
// ================================================================
// TOAST NOTIFIKASI
// ================================================================
if ($toast != ""):
    [$t_type, $t_msg] = explode("|", $toast, 2);
    $cls  = $t_type == 'success' ? 'toast-ok'  : 'toast-err';
    $ikon = $t_type == 'success' ? 'check_circle' : 'error';
    $jdl  = $t_type == 'success' ? 'Berhasil!'   : 'Perhatian!';
?>
<div id="toastWrap" class="toast-wrap <?= $cls ?>">
    <div class="toast-icon"><span class="material-symbols-outlined"><?= $ikon ?></span></div>
    <div style="flex:1">
        <div class="toast-title"><?= $jdl ?></div>
        <div class="toast-msg"><?= htmlspecialchars($t_msg) ?></div>
    </div>
    <button class="toast-close" onclick="document.getElementById('toastWrap').style.display='none'">✕</button>
</div>
<?php endif; ?>
