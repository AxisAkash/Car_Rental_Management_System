<section class="nv-section invoice-section">
    <div class="nv-container">
        <div class="success-card">
            <p class="eyebrow">Error 500</p>
            <h1>Something went wrong</h1>
            <p><?= e($message ?? '') ?></p>
            <?php if (!empty($debug)): ?><pre class="error-debug"><?= e($debug) ?></pre><?php endif; ?>
            <div class="action-row center-actions">
                <a class="nv-btn nv-btn-primary" href="<?= url('/') ?>">Back to home</a>
                <a class="nv-btn nv-btn-secondary" href="<?= url('/cars') ?>">Browse cars</a>
            </div>
        </div>
    </div>
</section>
