<?php /** @var string $message  @var ?string $debug */ ?>
<section class="error-page">
    <span class="empty-state__icon error-page__icon"><?= icon('search') ?></span>
    <span class="error-page__code">ERROR 404</span>
    <h1>We couldn't find that page</h1>
    <p class="muted"><?= e($message ?? '') ?></p>
    <?php if (!empty($debug)): ?><pre class="error-debug"><?= e($debug) ?></pre><?php endif; ?>
    <div class="cluster">
        <a class="btn btn--primary" href="<?= e(url('/')) ?>"><?= icon('home') ?><span>Go to the home page</span></a>
        <a class="btn btn--secondary" href="<?= e(url('/cars')) ?>">Browse cars</a>
    </div>
</section>
