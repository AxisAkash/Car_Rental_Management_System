<?php
/**
 * Fixed notification area. Flash messages from the server are rendered here, so they
 * also show without JavaScript; app.js adds new toasts and auto-dismisses them.
 */
$flashes = array_filter(['success' => Session::pullFlash('success'), 'error' => Session::pullFlash('error')]);
?>
<div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="false">
    <?php foreach ($flashes as $type => $message): ?>
        <div class="toast toast--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
            <?= icon($type === 'error' ? 'alert' : 'check-circle') ?>
            <div class="toast__body"><?= e($message) ?></div>
            <button class="toast__close" type="button" data-toast-close aria-label="Dismiss"><?= icon('x', 'icon--sm') ?></button>
        </div>
    <?php endforeach; ?>
</div>
